<?php

use App\Http\Middleware\EnsureBackendAuthenticated;
use App\Http\Middleware\RequireDailyLogin;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            RequireDailyLogin::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'backend.auth' => EnsureBackendAuthenticated::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'midtrans-callback',
        ]);

        $middleware->redirectGuestsTo(function ($request) {
            return $request->is('admin') || $request->is('admin/*')
                ? route('admin.login')
                : route('client.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi telah berakhir. Silakan muat ulang halaman dan coba lagi.',
                ], 419);
            }

            $request->session()->regenerateToken();
            $loginRoute = $request->is('admin', 'admin/*')
                ? 'admin.login'
                : ($request->is('client', 'client/*') ? 'client.login' : 'login');
            $context = $request->input('ctx', $request->query('ctx'));
            $loginParameters = $loginRoute === 'admin.login'
                && in_array($context, ['admin', 'owner', 'kasir', 'mekanik'], true)
                    ? ['ctx' => $context]
                    : [];
            $redirect = redirect()
                ->route($loginRoute, $loginParameters)
                ->with('error', 'Sesi telah berakhir. Silakan masuk kembali.');

            if ($request->is('admin/login', 'client/login', 'login')) {
                $redirect->withInput($request->except(['password', 'password_confirmation', '_token']));
            }

            return $redirect;
        });
    })->create();
