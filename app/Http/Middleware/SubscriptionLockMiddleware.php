<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionLockMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $expiresAtRaw = config('uptoware.subscription_expires_at');
        if (!$expiresAtRaw) {
            return $next($request);
        }

        $expiresAt = Carbon::parse($expiresAtRaw)->endOfDay();
        $graceDays = (int) config('uptoware.subscription_grace_days', 5);
        $warningDays = (int) config('uptoware.subscription_warning_days', 15);
        $lockAt = $expiresAt->copy()->addDays($graceDays);
        $now = now();

        if ($now->greaterThan($lockAt)) {
            $user = Auth::user();
            if ($user && !$user->isOwner()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with(
                    'error',
                    'Your clinic subscription has expired. Please contact Uptoware Technologies to renew.'
                );
            }

            View::share('subscriptionExpiredBanner', 'Subscription expired on ' . $expiresAt->format('d M Y') . '. Non-owner logins are paused.');
        } elseif ($now->greaterThanOrEqualTo($expiresAt->copy()->subDays($warningDays))) {
            $daysLeft = (int) max(0, $now->diffInDays($expiresAt, false));
            View::share(
                'subscriptionWarningBanner',
                $daysLeft > 0
                    ? "Subscription renewal due in {$daysLeft} day(s) (expires {$expiresAt->format('d M Y')})."
                    : "Subscription expired on {$expiresAt->format('d M Y')} (in grace period until {$lockAt->format('d M Y')})."
            );
        }

        return $next($request);
    }
}
