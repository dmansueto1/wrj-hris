<?php

namespace Tests\Feature\Attendance;

use App\Livewire\Attendance\Kiosk;
use App\Models\Attendance;
use App\Models\Project;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * T-23: the kiosk's default mode, where a worker picks their name instead of signing in.
 */
class KioskPickNameTest extends TestCase
{
    use RefreshDatabase;

    public function testTheKioskShowsTheNameListAndNoUsernameOrPassword(): void
    {
        $this->get(route('kiosk'))
            ->assertOk()
            ->assertSee('Select employee')
            ->assertSee('Choose employee to continue.')
            ->assertSeeHtml('data-test="kiosk-employee-select"')
            ->assertDontSeeHtml('wire:model="username"')
            ->assertDontSeeHtml('wire:model="password"');
    }

    public function testTheListHoldsActiveUsersWhoCanClockInNameOrder(): void
    {
        $ben = User::factory()->worker()->create(['first_name' => 'Ben', 'last_name' => 'Cruz', 'employee_no' => 'EMP-0002']);
        $ana = User::factory()->staff()->create(['first_name' => 'Ana', 'last_name' => 'Abad', 'employee_no' => 'EMP-0001']);
        $inactive = User::factory()->worker()->inactive()->create(['last_name' => 'Inactive']);
        $archived = User::factory()->worker()->create(['last_name' => 'Archived']);
        $archived->delete();
        $noRole = User::factory()->create(['last_name' => 'Norole']);
        Role::findOrCreate('visitor');
        $noRole->assignRole('visitor');

        $options = Livewire::test(Kiosk::class)->instance()->employeeOptions;

        $this->assertSame([
            ['value' => (string) $ana->id, 'label' => 'Abad, Ana', 'hint' => 'EMP-0001'],
            ['value' => (string) $ben->id, 'label' => 'Cruz, Ben', 'hint' => 'EMP-0002'],
        ], $options);
        $this->assertNotContains((string) $inactive->id, array_column($options, 'value'));
    }

    public function testPickingANameAndClockingInRecordsTheAttendanceWithoutLoggingIn(): void
    {
        $worker = User::factory()->worker()->create(['first_name' => 'Juan', 'last_name' => 'Dela Cruz']);
        $project = Project::factory()->ongoing()->create();

        $this->choose($worker)
            ->assertHasNoErrors()
            ->assertSet('verifiedUserId', $worker->id)
            ->assertSee('Hi, Juan Dela Cruz')
            ->set('projectId', $project->id)
            ->call('clockIn')
            ->assertHasNoErrors()
            ->assertSet('userId', '')
            ->assertSet('verifiedUserId', null)
            ->assertDispatched('kiosk-duty-recorded');

        $duty = Attendance::sole();
        $this->assertSame($worker->id, $duty->user_id);
        $this->assertSame(Attendance::STATUS_OPEN, $duty->status);
        $this->assertGuest();
    }

    public function testAUserClockedInSeesClockOutAndClockingOutClosesTheAttendance(): void
    {
        $worker = User::factory()->worker()->create();
        $project = Project::factory()->ongoing()->create();
        $this->choose($worker)->set('projectId', $project->id)->call('clockIn');

        $this->choose($worker)
            ->assertSeeHtml('data-test="kiosk-clock-out-button"')
            ->call('clockOut')
            ->assertHasNoErrors();

        $this->assertSame(Attendance::STATUS_CLOSED, Attendance::sole()->status);
    }

    public function testContinueWithoutANameShowsAnError(): void
    {
        Livewire::test(Kiosk::class)
            ->call('choose')
            ->assertHasErrors('userId')
            ->assertSet('verifiedUserId', null);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unlistedUsers(): array
    {
        return ['inactive' => ['inactive'], 'archived' => ['archived'], 'no clock permission' => ['no-permission'], 'unknown' => ['unknown']];
    }

    #[DataProvider('unlistedUsers')]
    public function testAUserNotOnTheListCannotBeChosen(string $case): void
    {
        $userId = match ($case) {
            'inactive' => User::factory()->worker()->inactive()->create()->id,
            'archived' => tap(User::factory()->worker()->create())->delete()->id,
            'no-permission' => tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::findOrCreate('visitor')))->id,
            'unknown' => 999999,
        };

        Livewire::test(Kiosk::class)
            ->set('userId', (string) $userId)
            ->call('choose')
            ->assertHasErrors(['userId' => 'Choose your name from the list.'])
            ->assertSet('verifiedUserId', null);
    }

    public function testAChoiceOlderThanTheKioskTimeMustBeRepeated(): void
    {
        $worker = User::factory()->worker()->create();
        $project = Project::factory()->ongoing()->create();

        $kiosk = $this->choose($worker)->set('projectId', $project->id);

        $this->travel(121)->seconds();

        $kiosk->call('clockIn')
            ->assertHasErrors(['userId' => 'Please choose your name again.'])
            ->assertSet('verifiedUserId', null);

        $this->assertSame(0, Attendance::count());
    }

    public function testANamePickedBeforeSignInIsTurnedOnCannotClockIn(): void
    {
        $worker = User::factory()->worker()->create();
        $project = Project::factory()->ongoing()->create();

        $kiosk = $this->choose($worker)->set('projectId', $project->id);

        Settings::fake(['kiosk_require_login' => '1']);

        $kiosk->call('clockIn')
            ->assertHasErrors('username')
            ->assertSet('verifiedUserId', null);

        $this->assertSame(0, Attendance::count());
    }

    public function testThePasswordStepIsRefusedInNameMode(): void
    {
        $worker = User::factory()->worker()->create();

        Livewire::test(Kiosk::class)
            ->set('username', $worker->username)
            ->set('password', 'password')
            ->call('verify')
            ->assertForbidden();
    }

    public function testADeviceThatIsNotApprovedCannotChooseAName(): void
    {
        Settings::fake(['attendance_require_approved_device' => '1']);
        $worker = User::factory()->worker()->create();

        Livewire::test(Kiosk::class)
            ->set('userId', (string) $worker->id)
            ->call('choose')
            ->assertForbidden();
    }

    public function testThePhotoIsStillRequiredWhenTurnedOn(): void
    {
        Storage::fake('local');
        Settings::fake(['attendance_require_photo' => '1']);
        $worker = User::factory()->worker()->create();
        $project = Project::factory()->ongoing()->create();

        $this->choose($worker)->set('projectId', $project->id)->call('clockIn')->assertHasErrors('photo');
        $this->assertSame(0, Attendance::count());

        $this->choose($worker)
            ->set('projectId', $project->id)
            ->set('photo', UploadedFile::fake()->image('me.jpg', 720, 960))
            ->call('clockIn')
            ->assertHasNoErrors();

        $this->assertNotNull(Attendance::sole()->clock_in_photo_path);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function roles(): array
    {
        return ['admin' => ['admin'], 'staff' => ['staff'], 'warehouseman' => ['warehouseman'], 'worker' => ['worker']];
    }

    #[DataProvider('roles')]
    public function testEveryRoleCanBePickedAndClockInAndOut(string $role): void
    {
        $user = User::factory()->{$role}()->create();
        $project = Project::factory()->ongoing()->create();

        $this->choose($user)->set('projectId', $project->id)->call('clockIn')->assertHasNoErrors();
        $this->choose($user)->call('clockOut')->assertHasNoErrors();

        $this->assertSame(Attendance::STATUS_CLOSED, Attendance::sole()->status);
    }

    public function testStartOverClearsTheChosenName(): void
    {
        $worker = User::factory()->worker()->create();

        $this->choose($worker)
            ->call('startOver')
            ->assertSet('userId', '')
            ->assertSet('verifiedUserId', null)
            ->assertSee('Choose employee to continue.');
    }

    public function testSignInModeShowsUsernameAndPasswordAndRefusesChoosing(): void
    {
        Settings::fake(['kiosk_require_login' => '1']);
        $worker = User::factory()->worker()->create();

        $this->get(route('kiosk'))
            ->assertSeeHtml('wire:model="username"')
            ->assertSeeHtml('wire:model="password"')
            ->assertDontSeeHtml('data-test="kiosk-employee-select"');

        Livewire::test(Kiosk::class)
            ->set('userId', (string) $worker->id)
            ->call('choose')
            ->assertForbidden();
    }

    private function choose(User $user): Testable
    {
        return Livewire::test(Kiosk::class)
            ->set('userId', (string) $user->id)
            ->call('choose');
    }
}
