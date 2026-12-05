<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureBackendAuthenticated;
use App\Support\BackendAuth;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EnsureBackendAuthenticatedTest extends TestCase
{
    #[DataProvider('backendRoles')]
    public function test_backend_get_requests_are_pinned_to_the_resolved_role(string $role): void
    {
        $request = Request::create('/admin/payment');

        $backendAuth = $this->createMock(BackendAuth::class);
        $backendAuth->expects($this->once())
            ->method('activeGuards')
            ->willReturn([]);
        $backendAuth->expects($this->once())
            ->method('resolveGuard')
            ->with($request)
            ->willReturn($role);

        $guard = $this->createMock(StatefulGuard::class);
        $guard->expects($this->once())
            ->method('check')
            ->willReturn(true);

        Auth::shouldReceive('guard')
            ->once()
            ->with($role)
            ->andReturn($guard);

        $response = (new EnsureBackendAuthenticated($backendAuth))
            ->handle($request, fn () => response('OK'));

        $this->assertSame('/admin/payment', parse_url($response->getTargetUrl(), PHP_URL_PATH));
        $this->assertSame('ctx='.$role, parse_url($response->getTargetUrl(), PHP_URL_QUERY));
    }

    public function test_unscoped_backend_request_is_rejected_when_multiple_roles_are_authenticated(): void
    {
        $request = Request::create('/admin/payment');

        $backendAuth = $this->createMock(BackendAuth::class);
        $backendAuth->expects($this->once())
            ->method('activeGuards')
            ->willReturn(['admin', 'owner']);
        $backendAuth->expects($this->never())
            ->method('resolveGuard');

        $response = (new EnsureBackendAuthenticated($backendAuth))
            ->handle($request, fn () => response('OK'));

        $this->assertSame(route('admin.login'), $response->getTargetUrl());
    }

    public function test_request_with_an_unavailable_role_does_not_fall_back_to_another_role(): void
    {
        $request = Request::create('/admin/payment?ctx=owner');

        $backendAuth = $this->createMock(BackendAuth::class);
        $backendAuth->expects($this->once())
            ->method('resolveGuard')
            ->with($request)
            ->willReturn('admin');

        $guard = $this->createMock(StatefulGuard::class);
        $guard->expects($this->once())
            ->method('check')
            ->willReturn(true);

        Auth::shouldReceive('guard')
            ->once()
            ->with('admin')
            ->andReturn($guard);

        $response = (new EnsureBackendAuthenticated($backendAuth))
            ->handle($request, fn () => response('OK'));

        $this->assertSame(route('admin.login', ['ctx' => 'owner']), $response->getTargetUrl());
    }

    public static function backendRoles(): array
    {
        return [
            'admin' => ['admin'],
            'owner' => ['owner'],
            'kasir' => ['kasir'],
            'mekanik' => ['mekanik'],
        ];
    }
}
