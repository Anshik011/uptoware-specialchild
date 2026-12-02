<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ClinicSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = [
            'clinic_name' => ClinicSetting::getValue('clinic_name', 'Uptoware SpecialCare'),
            'clinic_gstin' => ClinicSetting::getValue('clinic_gstin', ''),
            'clinic_address' => ClinicSetting::getValue('clinic_address', ''),
            'clinic_phone' => ClinicSetting::getValue('clinic_phone', ''),
            'smtp_host' => ClinicSetting::getValue('smtp_host', ''),
            'smtp_port' => ClinicSetting::getValue('smtp_port', '587'),
            'smtp_username' => ClinicSetting::getValue('smtp_username', ''),
            'whatsapp_phone_number_id' => ClinicSetting::getValue('whatsapp_phone_number_id', ''),
            'razorpay_key_id' => ClinicSetting::getValue('razorpay_key_id', ''),
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $plainKeys = ['clinic_name', 'clinic_gstin', 'clinic_address', 'clinic_phone', 'smtp_host', 'smtp_port', 'smtp_username', 'whatsapp_phone_number_id', 'razorpay_key_id'];
        foreach ($plainKeys as $key) {
            if ($request->has($key)) {
                ClinicSetting::setValue($key, $request->input($key), false);
            }
        }

        $encryptedKeys = ['smtp_password', 'whatsapp_token', 'razorpay_key_secret', 'razorpay_webhook_secret'];
        foreach ($encryptedKeys as $key) {
            if ($request->filled($key)) {
                ClinicSetting::setValue($key, $request->input($key), true);
            }
        }

        ActivityLog::record('settings_updated', 'Updated clinic settings and API credentials');

        return back()->with('success', 'Settings saved securely.');
    }

    public function testConnection(Request $request, string $service)
    {
        try {
            if ($service === 'razorpay') {
                $key = ClinicSetting::getValue('razorpay_key_id');
                $secret = ClinicSetting::getValue('razorpay_key_secret');
                if (!$key || !$secret) {
                    return back()->with('error', 'Razorpay keys not configured.');
                }
                $res = Http::withBasicAuth($key, $secret)->get('https://api.razorpay.com/v1/payments?count=1');
                return $res->successful()
                    ? back()->with('success', 'Razorpay API connection successful!')
                    : back()->with('error', 'Razorpay API connection failed.');
            }

            if ($service === 'whatsapp') {
                $token = ClinicSetting::getValue('whatsapp_token');
                $phoneId = ClinicSetting::getValue('whatsapp_phone_number_id');
                if (!$token || !$phoneId) {
                    return back()->with('error', 'WhatsApp credentials not configured.');
                }
                $res = Http::withToken($token)->get("https://graph.facebook.com/v19.0/{$phoneId}");
                return $res->successful()
                    ? back()->with('success', 'Meta WhatsApp Cloud API connection successful!')
                    : back()->with('error', 'WhatsApp API connection failed.');
            }

            if ($service === 'smtp') {
                Mail::raw('Uptoware SpecialCare SMTP Test', fn ($m) => $m->to(auth()->user()->email)->subject('SMTP Test'));
                return back()->with('success', 'Test email dispatched to ' . auth()->user()->email);
            }
        } catch (\Throwable $e) {
            return back()->with('error', ucfirst($service) . ' test failed: ' . $e->getMessage());
        }

        return back()->with('error', 'Unknown service.');
    }

    public function downloadBackup()
    {
        Artisan::call('uptoware:backup');
        $files = glob(storage_path('app/backups/*.zip')) ?: [];
        if (empty($files)) {
            return back()->with('error', 'Backup archive could not be created.');
        }
        rsort($files);
        ActivityLog::record('backup', 'Downloaded full system backup');
        return response()->download($files[0]);
    }

    public function activityLogs()
    {
        $logs = ActivityLog::with('user')->latest('created_at')->paginate(30);
        return view('settings.activity-logs', compact('logs'));
    }
}
