<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\BackendAuth;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class BackendAuthTest extends TestCase
{
    public function test_requested_authenticated_role_takes_precedence_over_stale_active_guard(): void
    {
        $admin = new User();
        $admin->setAttribute('role', 'admin');

        $adminGuard = $this->createMock(StatefulGuard::class);
        $adminGuard->expects($this->once())
            ->method('user')
            ->willReturn($admin);

        Auth::shouldReceive('guard')
            ->once()
            ->with('admin')
            ->andReturn($adminGuard);

        $session = new Store('backend-auth-test', new NullSessionHandler());
        $session->start();
        $session->put('active_backend_guard', 'owner');

        $request = Request::create('/admin/booking?ctx=admin');
        $request->setLaravelSession($session);

        $this->assertSame('admin', app(BackendAuth::class)->resolveGuard($request));
    }

    public function test_role_scoped_resolution_prefers_requested_authenticated_role(): void
    {
        $admin = new User();
        $admin->setAttribute('role', 'admin');

        $adminGuard = $this->createMock(StatefulGuard::class);
        $adminGuard->expects($this->once())
            ->method('user')
            ->willReturn($admin);

        Auth::shouldReceive('guard')
            ->once()
            ->with('admin')
            ->andReturn($adminGuard);

        $session = new Store('backend-auth-role-test', new NullSessionHandler());
        $session->start();
        $session->put('active_backend_guard', 'owner');

        $request = Request::create('/admin/booking?ctx=admin');
        $request->setLaravelSession($session);

        $this->assertSame('admin', app(BackendAuth::class)->resolveGuardForRoles(['admin', 'owner'], $request));
    }
}
