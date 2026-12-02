<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ClinicSetting;
use App\Models\Invoice;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class BillingAndExportController extends Controller
{
    public function downloadInvoicePdf(Invoice $invoice)
    {
        $user = Auth::user();
        $invoice->load('student');

        if ($user->isParent() && $invoice->student->parent_user_id !== $user->id) {
            abort(403);
        }
        if ($user->isTherapist()) {
            abort(403, 'Unauthorized: Therapists cannot access billing.');
        }

        $clinic = [
            'name' => ClinicSetting::getValue('clinic_name', 'Uptoware SpecialCare'),
            'gstin' => ClinicSetting::getValue('clinic_gstin', ''),
            'address' => ClinicSetting::getValue('clinic_address', ''),
            'phone' => ClinicSetting::getValue('clinic_phone', ''),
        ];

        $pdf = Pdf::loadView('pdfs.invoice', compact('invoice', 'clinic'));
        return $pdf->download("{$invoice->invoice_no}.pdf");
    }

    public function downloadProgressPdf(Student $student)
    {
        $user = Auth::user();
        if ($user->isParent() && $student->parent_user_id !== $user->id) {
            abort(403);
        }

        $student->load(['iepGoals', 'diagnosticAssessment', 'therapySessions', 'sessionPacks']);
        $clinicName = ClinicSetting::getValue('clinic_name', 'Uptoware SpecialCare');

        $pdf = Pdf::loadView('pdfs.progress', compact('student', 'clinicName'));
        return $pdf->download("IEP-Progress-{$student->admission_no}.pdf");
    }

    public function exportCaCsv(Request $request)
    {
        abort_unless(Auth::user()->canAccessBilling(), 403);

        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->endOfMonth()->toDateString());

        $invoices = Invoice::with('student')
            ->whereBetween('invoice_date', [$from, $to])
            ->orderBy('invoice_date')
            ->get();

        $filename = "CA-Billing-Export-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($invoices) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Invoice No', 'Invoice Date', 'Student', 'Admission No',
                'Description', 'Subtotal', 'GST %', 'CGST', 'SGST', 'IGST',
                'Total Amount', 'Status', 'Payment Mode', 'Paid Date', 'Transaction Ref',
            ]);

            foreach ($invoices as $inv) {
                fputcsv($out, [
                    $inv->invoice_no,
                    $inv->invoice_date?->format('Y-m-d'),
                    $inv->student?->full_name ?? 'N/A',
                    $inv->student?->admission_no ?? 'N/A',
                    $inv->item_description,
                    number_format((float) $inv->subtotal_amount, 2, '.', ''),
                    number_format((float) $inv->gst_rate, 2, '.', ''),
                    number_format((float) $inv->cgst_amount, 2, '.', ''),
                    number_format((float) $inv->sgst_amount, 2, '.', ''),
                    number_format((float) $inv->igst_amount, 2, '.', ''),
                    number_format((float) $inv->amount, 2, '.', ''),
                    strtoupper($inv->status),
                    $inv->payment_mode ?? $inv->payment_method ?? 'N/A',
                    $inv->paid_date?->format('Y-m-d') ?? '',
                    $inv->razorpay_payment_id ?? $inv->transaction_reference ?? '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function createRazorpayLink(Invoice $invoice)
    {
        abort_unless(Auth::user()->canAccessBilling(), 403);

        $key = ClinicSetting::getValue('razorpay_key_id');
        $secret = ClinicSetting::getValue('razorpay_key_secret');

        if (!$key || !$secret) {
            return back()->with('error', 'Razorpay API keys are not configured in Settings.');
        }

        $invoice->load('student');
        $response = Http::withBasicAuth($key, $secret)->post('https://api.razorpay.com/v1/payment_links', [
            'amount' => (int) round((float) $invoice->amount * 100),
            'currency' => 'INR',
            'description' => "{$invoice->invoice_no} - {$invoice->item_description}",
            'customer' => [
                'name' => $invoice->student?->guardian_name ?? 'Parent',
                'email' => $invoice->student?->guardian_email ?? '',
                'contact' => $invoice->student?->guardian_phone ?? '',
            ],
            'reference_id' => $invoice->invoice_no,
        ]);

        if ($response->failed()) {
            return back()->with('error', 'Failed to create Razorpay payment link.');
        }

        $data = $response->json();
        $invoice->update([
            'razorpay_payment_link_id' => $data['id'] ?? null,
            'razorpay_payment_link_url' => $data['short_url'] ?? null,
        ]);

        ActivityLog::record('updated', "Created Razorpay payment link for {$invoice->invoice_no}", $invoice);

        return back()->with('success', 'Razorpay payment link generated: ' . ($data['short_url'] ?? ''));
    }

    public function razorpayWebhook(Request $request)
    {
        $secret = ClinicSetting::getValue('razorpay_webhook_secret');
        $signature = $request->header('X-Razorpay-Signature');
        $payload = $request->getContent();

        if ($secret) {
            $expected = hash_hmac('sha256', $payload, $secret);
            if (!hash_equals($expected, (string) $signature)) {
                return response()->json(['error' => 'Invalid signature'], 400);
            }
        }

        $data = $request->json()->all();
        $event = $data['event'] ?? '';

        if ($event === 'payment_link.paid' || $event === 'payment.captured') {
            $linkId = $data['payload']['payment_link']['entity']['id'] ?? null;
            $paymentId = $data['payload']['payment']['entity']['id'] ?? null;
            $refId = $data['payload']['payment_link']['entity']['reference_id'] ?? null;

            $invoice = Invoice::when($linkId, fn ($q) => $q->where('razorpay_payment_link_id', $linkId))
                ->when(!$linkId && $refId, fn ($q) => $q->where('invoice_no', $refId))
                ->first();

            if ($invoice) {
                $invoice->update([
                    'status' => 'paid',
                    'paid_date' => now()->toDateString(),
                    'payment_mode' => 'Razorpay',
                    'razorpay_payment_id' => $paymentId,
                ]);
                ActivityLog::record('payment', "Invoice {$invoice->invoice_no} marked Paid via Razorpay webhook", $invoice);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    public function sendWeeklyWhatsAppDigest(Student $student)
    {
        $token = ClinicSetting::getValue('whatsapp_token');
        $phoneId = ClinicSetting::getValue('whatsapp_phone_number_id');

        $sessionsCount = $student->therapySessions()->where('session_date', '>=', now()->subDays(7))->count();
        $avgMastery = (int) round($student->iepGoals()->avg('progress_percentage') ?? 0);
        $message = "Hello {$student->guardian_name}, Weekly Update for {$student->full_name}: "
            . "{$sessionsCount} therapy session(s) attended this week. Overall IEP mastery: {$avgMastery}%. "
            . "- Uptoware SpecialCare";

        if (!$token || !$phoneId) {
            return back()->with('error', 'Meta WhatsApp Cloud API is not configured in Settings.');
        }

        $phone = preg_replace('/\D+/', '', (string) $student->guardian_phone);
        $res = Http::withToken($token)->post("https://graph.facebook.com/v19.0/{$phoneId}/messages", [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
            'type' => 'text',
            'text' => ['body' => $message],
        ]);

        if ($res->failed()) {
            return back()->with('error', 'WhatsApp API returned an error.');
        }

        ActivityLog::record('whatsapp_digest', "Sent weekly WhatsApp digest for {$student->full_name}", $student);
        return back()->with('success', "Weekly WhatsApp digest sent to {$student->guardian_name}!");
    }
}
