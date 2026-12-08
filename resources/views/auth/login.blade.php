<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Uptoware SpecialCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: "Plus Jakarta Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col justify-center py-10 sm:px-6 lg:px-8 text-slate-800 antialiased">

    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center px-4">
        <img src="{{ asset('images/uptoware-logo.png') }}" alt="Uptoware Technologies" class="h-12 mx-auto mb-3 object-contain">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Uptoware SpecialCare</h1>
        <p class="text-xs font-bold text-slate-500 mt-1 uppercase tracking-wider">Special Child Therapy &amp; Clinical Management</p>
    </div>

    <div class="mt-6 sm:mx-auto sm:w-full sm:max-w-md px-4">
        @if(session('success'))
            <div class="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="bg-white p-6 sm:p-8 shadow-sm rounded-2xl border border-slate-200">
            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Email Address</label>
                    <input id="email" type="email" name="email" required autofocus value="{{ old('email') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-bold text-slate-700">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Forgot password?</a>
                    </div>
                    <input id="password" type="password" name="password" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>

                <div class="flex items-center">
                    <input id="remember" type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <label for="remember" class="ml-2 block text-xs font-medium text-slate-600">Keep me signed in</label>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-sm transition">
                    Sign In
                </button>
            </form>

            @if(config('app.demo_mode', config('uptoware.demo_mode', true)))
                <div class="mt-6 pt-5 border-t border-slate-200">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 text-center mb-3">1-Click Demo Access by Role</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach([
                            ['role' => 'admin', 'label' => 'Admin', 'cls' => 'bg-indigo-50 text-indigo-700 border-indigo-200 hover:bg-indigo-100'],
                            ['role' => 'lead_therapist', 'label' => 'Lead Therapist', 'cls' => 'bg-teal-50 text-teal-700 border-teal-200 hover:bg-teal-100'],
                            ['role' => 'therapist', 'label' => 'Therapist', 'cls' => 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'],
                            ['role' => 'receptionist', 'label' => 'Receptionist', 'cls' => 'bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100'],
                            ['role' => 'parent', 'label' => 'Parent', 'cls' => 'bg-purple-50 text-purple-700 border-purple-200 hover:bg-purple-100'],
                        ] as $demo)
                            <form method="POST" action="{{ route('demo.login') }}">
                                @csrf
                                <input type="hidden" name="role" value="{{ $demo['role'] }}">
                                <button type="submit" class="w-full py-2 px-2.5 rounded-xl border text-xs font-bold transition {{ $demo['cls'] }}">
                                    {{ $demo['label'] }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <p class="mt-6 text-center text-xs text-slate-400">
            &copy; {{ date('Y') }} Uptoware Technologies. All rights reserved.
        </p>
    </div>

</body>
</html>
