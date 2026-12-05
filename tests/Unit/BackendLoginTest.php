<?php

namespace Tests\Unit;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\BackendAuth;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BackendLoginTest extends TestCase
{
    #[DataProvider('backendRoles')]
    public function test_signing_into_one_backend_role_does_not_log_out_other_roles(
        string $role,
        string $route
    ): void {
        $user = new User();
        $user->setAttribute('role', $role);

        $request = new class($user) extends LoginRequest {
            public function __construct(private User $backendUser)
            {
                parent::__construct();
            }

            public function authenticateBackend(): User
            {
                return $this->backendUser;
            }
        };

        $session = new Store('backend-login-test', new NullSessionHandler());
        $session->start();
        $request->setLaravelSession($session);

        $guard = $this->createMock(StatefulGuard::class);
        $guard->expects($this->once())
            ->method('login')
            ->with($user);

        Auth::shouldReceive('guard')
            ->once()
            ->with($role)
            ->andReturn($guard);

        $response = (new AuthenticatedSessionController(new BackendAuth()))->store($request);

        $this->assertSame(route($route, ['ctx' => $role]), $response->getTargetUrl());
    }

    public static function backendRoles(): array
    {
        return [
            'admin' => ['admin', 'admin.dashboard.index'],
            'owner' => ['owner', 'admin.dashboard.index'],
            'kasir' => ['kasir', 'admin.transactions.index'],
            'mekanik' => ['mekanik', 'admin.booking.index'],
        ];
    }
}
