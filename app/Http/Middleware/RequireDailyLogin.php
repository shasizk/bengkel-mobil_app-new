<?php

namespace App\Http\Middleware;

use App\Support\BackendAuth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireDailyLogin
{
    /**
     * Require an authenticated user to sign in again on the next calendar day.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guards = array_merge(BackendAuth::BACKEND_GUARDS, ['client', 'web']);
        $authenticatedGuards = array_values(array_filter(
            $guards,
            fn (string $guard): bool => Auth::guard($guard)->check()
        ));

        if ($authenticatedGuards === []) {
            return $next($request);
        }

        $loginDate = $request->session()->get('auth.login_date');

        if (! is_string($loginDate) || $loginDate !== now()->toDateString()) {
            $guard = $authenticatedGuards[0];
            $user = Auth::guard($guard)->user();
            $backendGuard = app(BackendAuth::class)->guardForRole($user?->role);

            foreach ($authenticatedGuards as $authenticatedGuard) {
                Auth::guard($authenticatedGuard)->logout();
            }

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($backendGuard) {
                return redirect()->route('admin.login', ['ctx' => $backendGuard]);
            }

            return redirect()->route('client.login');
        }

        return $next($request);
    }
}
