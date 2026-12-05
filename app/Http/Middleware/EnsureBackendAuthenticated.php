<?php

namespace App\Http\Middleware;

use App\Support\BackendAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBackendAuthenticated
{
    public function __construct(
        protected BackendAuth $backendAuth
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $requestedGuard = $request->query('ctx') ?? $request->input('ctx');

        if (! in_array($requestedGuard, BackendAuth::BACKEND_GUARDS, true)
            && count($this->backendAuth->activeGuards()) > 1) {
            return redirect()
                ->route('admin.login')
                ->with('error', 'Halaman ini tidak memiliki konteks role. Silakan buka dari menu role yang sesuai.');
        }

        $guard = $this->backendAuth->resolveGuard($request);

        if (! $guard || ! auth($guard)->check()) {
            return redirect()->route('admin.login', array_filter([
                'ctx' => in_array($requestedGuard, BackendAuth::BACKEND_GUARDS, true) ? $requestedGuard : $guard,
            ]));
        }

        if (in_array($requestedGuard, BackendAuth::BACKEND_GUARDS, true)
            && $requestedGuard !== $guard) {
            return redirect()
                ->route('admin.login', ['ctx' => $requestedGuard])
                ->with('error', 'Sesi role tidak sesuai dengan halaman ini. Silakan masuk kembali.');
        }

        $request->attributes->set('backend_guard', $guard);
        $request->setUserResolver(fn () => auth($guard)->user());

        if (in_array($request->method(), ['GET', 'HEAD'], true)
            && $requestedGuard !== $guard) {
            return redirect()->to($request->fullUrlWithQuery(['ctx' => $guard]));
        }

        return $next($request);
    }
}
