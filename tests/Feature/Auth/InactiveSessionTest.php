<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InactiveSessionTest extends TestCase
{
    use RefreshDatabase;

    public function testALoggedInUserIsLoggedOutOnTheNextRequestAfterBeingDeactivated(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('clock'))->assertOk();

        app(UserService::class)->deactivate($staff, $admin);

        $this->get(route('clock'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => __('auth.inactive')]);
        $this->assertGuest();
    }

    public function testADeactivatedUserCannotComeBackWithTheRememberCookie(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        $login = $this->post(route('login.store'), [
            'username' => $staff->username,
            'password' => 'password',
            'remember' => 'on',
        ]);
        $recaller = collect($login->headers->getCookies())
            ->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_'));

        $this->assertNotNull($recaller, 'Logging in with "Remember me" should set a remember cookie.');

        app(UserService::class)->deactivate($staff, $admin);

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // The response cookie is already encrypted, so send it as-is.
        $this->withUnencryptedCookie($recaller->getName(), $recaller->getValue())
            ->get(route('clock'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function testADeactivatedUsersLivewireRequestGetsPageExpired(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('clock'))->assertOk();

        app(UserService::class)->deactivate($staff, $admin);

        $this->withHeaders(['X-Livewire' => 'true'])
            ->postJson(route('default-livewire.update'), ['components' => []])
            ->assertStatus(419);
        $this->assertGuest();
    }

    public function testActiveUsersAreNotAffected(): void
    {
        $this->actingAs(User::factory()->staff()->create())->get(route('clock'))->assertOk();
    }
}
