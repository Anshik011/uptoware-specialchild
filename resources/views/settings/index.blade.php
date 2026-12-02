@extends('layouts.app')

@section('title', 'Clinic Settings - Uptoware Technologies')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-8 space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Clinic Settings &amp; Integrations</h1>
            <p class="text-xs text-slate-500 mt-1">Encrypted configuration for Branding, GST, SMTP, WhatsApp Cloud API, and Razorpay.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('billing.exportCa') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50">
                Export CA Billing CSV
            </a>
            <a href="{{ route('settings.backup') }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800">
                Download Full Backup (ZIP)
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" class="bg-white p-6 rounded-2xl border border-slate-200 space-y-6">
        @csrf

        <div>
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Clinic Branding &amp; GST</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Clinic Name</label>
                    <input type="text" name="clinic_name" value="{{ $settings['clinic_name'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">GSTIN</label>
                    <input type="text" name="clinic_gstin" value="{{ $settings['clinic_gstin'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Clinic Phone</label>
                    <input type="text" name="clinic_phone" value="{{ $settings['clinic_phone'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Clinic Address</label>
                    <input type="text" name="clinic_address" value="{{ $settings['clinic_address'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Razorpay Payment Links &amp; Webhook</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Razorpay Key ID</label>
                    <input type="text" name="razorpay_key_id" value="{{ $settings['razorpay_key_id'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Razorpay Key Secret (Encrypted)</label>
                    <input type="password" name="razorpay_key_secret" placeholder="Leave blank to keep existing" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Webhook Secret (Encrypted)</label>
                    <input type="password" name="razorpay_webhook_secret" placeholder="Leave blank to keep existing" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-1.5">Webhook URL: <code>{{ url('/webhooks/razorpay') }}</code></p>
        </div>

        <div class="pt-4 border-t border-slate-100">
            <h2 class="text-sm font-extrabold text-slate-800 mb-3">Meta WhatsApp Cloud API &amp; SMTP Email</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">WhatsApp Phone Number ID</label>
                    <input type="text" name="whatsapp_phone_number_id" value="{{ $settings['whatsapp_phone_number_id'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">WhatsApp Access Token (Encrypted)</label>
                    <input type="password" name="whatsapp_token" placeholder="Leave blank to keep existing" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">SMTP Host</label>
                    <input type="text" name="smtp_host" value="{{ $settings['smtp_host'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">SMTP Port</label>
                    <input type="text" name="smtp_port" value="{{ $settings['smtp_port'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">SMTP Username</label>
                    <input type="text" name="smtp_username" value="{{ $settings['smtp_username'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">SMTP Password (Encrypted)</label>
                    <input type="password" name="smtp_password" placeholder="Leave blank to keep existing" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm">
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-slate-100">
            <div class="flex gap-2">
                <a href="{{ route('settings.test', 'smtp') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold hover:bg-slate-50">Test SMTP</a>
                <a href="{{ route('settings.test', 'whatsapp') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold hover:bg-slate-50">Test WhatsApp</a>
                <a href="{{ route('settings.test', 'razorpay') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold hover:bg-slate-50">Test Razorpay</a>
            </div>
            <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700">Save Settings</button>
        </div>
    </form>
</div>
@endsection
