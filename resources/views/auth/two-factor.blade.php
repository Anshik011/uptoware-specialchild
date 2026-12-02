<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>2FA Verification - Uptoware SpecialCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col justify-center py-10 px-4 text-slate-800 antialiased">
    <div class="sm:mx-auto sm:w-full sm:max-w-md bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-sm">
        <img src="{{ asset('images/uptoware-logo.png') }}" alt="Uptoware Technologies" class="h-10 mx-auto mb-4 object-contain">
        <h2 class="text-xl font-extrabold text-center text-slate-900 mb-1">Two-Factor Verification</h2>
        <p class="text-xs text-slate-500 text-center mb-5">Enter the 6-digit code sent to your email address.</p>

        @if(session('success'))
            <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('2fa.verify.post') }}" class="space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-xs font-bold text-slate-700 mb-1.5">6-Digit Code</label>
                <input id="code" type="text" name="code" maxlength="6" required autofocus
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-center tracking-widest text-lg font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
                Verify &amp; Sign In
            </button>
        </form>
    </div>
</body>
</html>
