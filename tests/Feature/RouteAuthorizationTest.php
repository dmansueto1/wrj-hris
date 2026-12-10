<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RouteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Expected status per page for admin, staff, worker and warehouseman (PRD section 3). Workers cannot
     * sign in (T-21): a signed-in worker is signed out and sent to the login page (302) on every page.
     *
     * @return array<string, array{string, int, int, int, int}>
     */
    public static function pages(): array
    {
        return [
            'Dashboard' => ['/dashboard', 200, 200, 302, 200],
            'Clock In/Out' => ['/clock', 200, 200, 302, 200],
            'My Attendance' => ['/attendance/mine', 200, 200, 302, 200],
            'All Attendance' => ['/attendance', 200, 200, 302, 403],
            'Projects' => ['/projects', 200, 200, 302, 403],
            'Material Entries' => ['/material-entries', 200, 200, 302, 200],
            'Materials' => ['/materials', 200, 200, 302, 403],
            'Users' => ['/users', 200, 403, 302, 403],
            'Devices' => ['/devices', 200, 403, 302, 403],
            'System Settings' => ['/system-settings', 200, 403, 302, 403],
            'Reports' => ['/reports', 200, 200, 302, 403],
        ];
    }

    #[DataProvider('pages')]
    public function testEachRoleCanOnlyOpenItsAllowedPages(string $url, int $admin, int $staff, int $worker, int $warehouseman): void
    {
        foreach (['admin' => $admin, 'staff' => $staff, 'worker' => $worker, 'warehouseman' => $warehouseman] as $role => $status) {
            // A recent password confirmation, so password.confirm (on /users) does not redirect.
            $this->actingAs(User::factory()->{$role}()->create())
                ->withSession(['auth.password_confirmed_at' => time()])
                ->get($url)
                ->assertStatus($status);

            if ($status === 302) {
                $this->assertGuest();
            }
        }
    }

    public function testAStaffTypingTheUsersUrlGets403AWorkerIsSignedOutAndAdminGets200(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get('/users')->assertForbidden();
        $this->actingAs(User::factory()->worker()->create())->get('/users')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->admin()->create())
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get('/users')
            ->assertOk();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function urls(): array
    {
        return array_map(fn (array $page) => [$page[0]], self::pages());
    }

    #[DataProvider('urls')]
    public function testGuestsAreSentToLogin(string $url): void
    {
        $this->get($url)->assertRedirect(route('login'));
    }
}
