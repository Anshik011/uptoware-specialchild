<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: bold; color: #0f172a; }
        .muted { color: #64748b; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #f1f5f9; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">{{ $clinic['name'] }}</div>
        @if($clinic['gstin'])<div class="muted">GSTIN: {{ $clinic['gstin'] }}</div>@endif
        @if($clinic['address'])<div class="muted">{{ $clinic['address'] }}</div>@endif
        <div class="muted">Powered by Uptoware Technologies</div>
    </div>

    <p><strong>Invoice No:</strong> {{ $invoice->invoice_no }} &nbsp;|&nbsp; <strong>Date:</strong> {{ $invoice->invoice_date?->format('d M Y') }} &nbsp;|&nbsp; <strong>Status:</strong> {{ strtoupper($invoice->status) }}</p>
    <p><strong>Student:</strong> {{ $invoice->student?->full_name }} ({{ $invoice->student?->admission_no }})<br>
       <strong>Guardian:</strong> {{ $invoice->student?->guardian_name }} ({{ $invoice->student?->guardian_phone }})</p>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="right">Subtotal (INR)</th>
                <th class="right">CGST</th>
                <th class="right">SGST</th>
                <th class="right">Total (INR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $invoice->item_description }}</td>
                <td class="right">{{ number_format((float) $invoice->subtotal_amount ?: (float) $invoice->amount, 2) }}</td>
                <td class="right">{{ number_format((float) $invoice->cgst_amount, 2) }}</td>
                <td class="right">{{ number_format((float) $invoice->sgst_amount, 2) }}</td>
                <td class="right"><strong>{{ number_format((float) $invoice->amount, 2) }}</strong></td>
            </tr>
        </tbody>
    </table>
</body>
</html>
