<?php

namespace Tests\Feature\Auth;

use App\Livewire\Attendance\Kiosk;
use App\Models\Attendance;
use App\Models\Project;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-21: workers cannot sign in to the web app; they clock in at the kiosk only.
 */
class WorkerSignInTest extends TestCase
{
    use RefreshDatabase;

    public function testAWorkerWithTheCorrectPasswordIsRejectedAsIncorrectCredentials(): void
    {
        $worker = User::factory()->worker()->create();

        $this->post(route('login.store'), [
            'username' => $worker->username,
            'password' => 'password',
        ])->assertSessionHasErrors(['username' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function testAnInactiveWorkerGetsTheIncorrectCredentialsMessage(): void
    {
        $worker = User::factory()->worker()->inactive()->create();

        $this->post(route('login.store'), [
            'username' => $worker->username,
            'password' => 'password',
        ])->assertSessionHasErrors(['username' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function testAWorkerSignInAttemptCountsTowardTheLockout(): void
    {
        $worker = User::factory()->worker()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['username' => $worker->username, 'password' => 'password']);
        }

        $this->post(route('login.store'), [
            'username' => $worker->username,
            'password' => 'password',
        ])->assertSessionHasErrors([
            'username' => 'Too many failed login attempts. Please try again in 15 minutes.',
        ]);

        $this->assertGuest();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rolesThatMaySignIn(): array
    {
        return [
            'admin' => ['admin'],
            'staff' => ['staff'],
        ];
    }

    #[DataProvider('rolesThatMaySignIn')]
    public function testAdminAndStaffCanStillSignIn(string $role): void
    {
        $user = User::factory()->{$role}()->create();

        $this->post(route('login.store'), [
            'username' => $user->username,
            'password' => 'password',
        ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function testAWorkerCanStillClockInAtTheKiosk(): void
    {
        Settings::fake(['kiosk_require_login' => '1']); // T-23: sign-in mode
        $worker = User::factory()->worker()->create();
        $project = Project::factory()->ongoing()->create();

        Livewire::test(Kiosk::class)
            ->set('username', $worker->username)
            ->set('password', 'password')
            ->call('verify')
            ->assertHasNoErrors()
            ->set('projectId', (string) $project->id)
            ->call('clockIn')
            ->assertHasNoErrors();

        $this->assertTrue(Attendance::query()->open()->where('user_id', $worker->id)->exists());
        $this->assertGuest();
    }

    public function testASignedInWorkerIsSignedOutOnTheNextRequest(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasNoErrors();

        $this->assertGuest();
    }

    public function testASignedInWorkerOpeningTheKioskIsSignedOutAndSeesTheKiosk(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->get(route('kiosk'))
            ->assertOk()
            ->assertSee('Attendance Kiosk');

        $this->assertGuest();
    }

    public function testAUserChangedToWorkerIsSignedOutOnTheNextRequest(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('attendance.mine'))->assertOk();

        $staff->syncRoles('worker');

        $this->get(route('attendance.mine'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function testALivewireRequestFromASignedInWorkerGets419(): void
    {
        $this->actingAs(User::factory()->worker()->create())
            ->withHeaders(['X-Livewire' => 'true'])
            ->postJson(route('default-livewire.update'), ['components' => []])
            ->assertStatus(419);

        $this->assertGuest();
    }

    /**
     * @return array<string, array{?string, bool}>
     */
    public static function dashboardAccess(): array
    {
        return [
            'admin' => ['admin', true],
            'staff' => ['staff', true],
            'worker' => ['worker', false],
            'guest' => [null, false],
        ];
    }

    #[DataProvider('dashboardAccess')]
    public function testOnlyRolesWithSignInCanOpenTheDashboard(?string $role, bool $allowed): void
    {
        if ($role !== null) {
            $this->actingAs(User::factory()->{$role}()->create());
        }

        $response = $this->get(route('dashboard'));

        $allowed ? $response->assertOk() : $response->assertRedirect(route('login'));
    }
}
