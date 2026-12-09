<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->isParent()) {
                return redirect()->route('parent.progress');
            }
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function showDemoLogin()
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->isParent()) {
                return redirect()->route('parent.progress');
            }
            return redirect()->route('dashboard');
        }

        return redirect()->route('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            ActivityLog::record('login_failed', "Failed login attempt for {$credentials['email']}");
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ])->onlyInput('email');
        }

        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            return back()->withErrors(['email' => 'Your account is deactivated. Contact your clinic administrator.']);
        }

        // Check subscription lock for non-owner accounts
        $expiresAtRaw = config('uptoware.subscription_expires_at');
        if ($expiresAtRaw && !$user->isOwner()) {
            $lockAt = Carbon::parse($expiresAtRaw)->endOfDay()->addDays((int) config('uptoware.subscription_grace_days', 5));
            if (now()->greaterThan($lockAt)) {
                Auth::logout();
                return back()->with('error', 'Your clinic subscription has expired. Please contact Uptoware Technologies to renew.');
            }
        }

        if ($user->two_factor_enabled) {
            $code = (string) random_int(100000, 999999);
            $user->forceFill([
                'two_factor_code' => $code,
                'two_factor_expires_at' => now()->addMinutes(10),
            ])->save();

            try {
                Mail::raw("Your Uptoware SpecialCare login verification code is: {$code}\nThis code expires in 10 minutes.", function ($msg) use ($user) {
                    $msg->to($user->email)->subject('Uptoware SpecialCare - 2FA Verification Code');
                });
            } catch (\Throwable) {
                // Mail failure should not crash; admin can check logs or configure SMTP
            }

            Auth::logout();
            $request->session()->put('2fa:user_id', $user->id);
            $request->session()->put('2fa:remember', $remember);

            return redirect()->route('2fa.verify')->with('success', 'A 6-digit verification code has been sent to your email.');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record('login', "User {$user->name} ({$user->role}) signed in", $user, [], $user->id);

        if ($user->isParent()) {
            return redirect()->intended(route('parent.progress'))->with('success', "Welcome back, {$user->name}!");
        }

        return redirect()->intended(route('dashboard'))->with('success', "Welcome back, {$user->name}!");
    }

    public function showTwoFactorForm(Request $request)
    {
        if (!$request->session()->has('2fa:user_id')) {
            return redirect()->route('login');
        }
        return view('auth.two-factor');
    }

    public function verifyTwoFactor(Request $request)
    {
        $request->validate(['code' => 'required|string|size:6']);
        $userId = $request->session()->get('2fa:user_id');
        $user = $userId ? User::find($userId) : null;

        if (!$user || $user->two_factor_code !== $request->code || !$user->two_factor_expires_at || now()->greaterThan($user->two_factor_expires_at)) {
            return back()->withErrors(['code' => 'Invalid or expired verification code.']);
        }

        $user->forceFill([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
            'last_login_at' => now(),
        ])->save();

        $remember = (bool) $request->session()->pull('2fa:remember', false);
        $request->session()->forget('2fa:user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        ActivityLog::record('login', "User {$user->name} ({$user->role}) signed in with 2FA", $user, [], $user->id);

        return $user->isParent()
            ? redirect()->intended(route('parent.progress'))->with('success', "Welcome back, {$user->name}!")
            : redirect()->intended(route('dashboard'))->with('success', "Welcome back, {$user->name}!");
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            ActivityLog::record('logout', "User {$user->name} signed out", $user, [], $user->id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out. Sign in to view data.');
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
                ActivityLog::record('password_reset', "Password reset for {$user->email}", $user, [], $user->id);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }

    public function demoLogin(Request $request)
    {
        if (!config('app.demo_mode', true) || !config('uptoware.demo_mode', true)) {
            abort(404);
        }

        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('session_packs')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            }
        } catch (\Throwable) {
            // Ignore if already migrated or DB permissions restrict DDL
        }

        $validated = $request->validate([
            'role' => 'required|in:admin,lead_therapist,therapist,receptionist,parent',
        ]);

        $demoProfiles = [
            'admin' => ['email' => 'admin@specialcare.com', 'name' => 'Admin Director', 'is_owner' => true],
            'lead_therapist' => ['email' => 'lead@specialcare.com', 'name' => 'Ananya Roy (Lead Therapist)', 'is_owner' => false],
            'therapist' => ['email' => 'priya@specialcare.com', 'name' => 'Dr. Priya Sharma (Therapist)', 'is_owner' => false],
            'receptionist' => ['email' => 'reception@specialcare.com', 'name' => 'Front Desk Receptionist', 'is_owner' => false],
            'parent' => ['email' => 'parent@specialcare.com', 'name' => 'Rajesh Gupta (Parent)', 'is_owner' => false],
        ];

        $profile = $demoProfiles[$validated['role']];
        $user = User::where('email', $profile['email'])->first();
        if (!$user) {
            $attrs = [
                'name' => $profile['name'],
                'email' => $profile['email'],
                'password' => Hash::make(Str::random(24)),
                'role' => $validated['role'],
                'is_active' => true,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'is_owner')) {
                $attrs['is_owner'] = $profile['is_owner'];
            }
            $user = User::create($attrs);
        }

        // Demo parents need a linked child record, otherwise the parent portal
        // has nothing to show on live databases that lack seeded students.
        if ($validated['role'] === 'parent' && !$user->isOwner()
            && !Student::where('parent_user_id', $user->id)->orWhere('guardian_email', $user->email)->exists()) {
            Student::create([
                'admission_no' => 'DEMO-' . $user->id,
                'parent_user_id' => $user->id,
                'first_name' => 'Aarav',
                'last_name' => 'Gupta',
                'dob' => '2018-05-10',
                'gender' => 'Male',
                'admission_date' => today()->toDateString(),
                'primary_diagnosis' => 'Autism Spectrum Disorder',
                'guardian_name' => $user->name,
                'guardian_relation' => 'Father',
                'guardian_phone' => $user->phone ?: '9876543210',
                'guardian_email' => $user->email,
                'status' => 'active',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        ActivityLog::record('login', "Demo 1-click login as {$user->name} ({$user->role})", $user, [], $user->id);

        return $user->isParent()
            ? redirect()->route('parent.progress')->with('success', "Signed in as {$user->name}")
            : redirect()->route('dashboard')->with('success', "Signed in as {$user->name}");
    }
}
