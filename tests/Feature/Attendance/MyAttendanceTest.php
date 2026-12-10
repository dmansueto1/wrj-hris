<?php

namespace Tests\Feature\Attendance;

use App\Livewire\Attendance\Mine;
use App\Models\Attendance;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MyAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Wednesday; the default range is Monday 2026-10-19 to Sunday 2026-10-25.
        $this->travelTo('2026-10-21 15:00:00');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function roles(): array
    {
        // Workers cannot sign in (T-21).
        return ['admin' => ['admin'], 'staff' => ['staff']];
    }

    #[DataProvider('roles')]
    public function testEveryRoleCanOpenTheirOwnAttendance(string $role): void
    {
        $this->actingAs(User::factory()->{$role}()->create())
            ->get(route('attendance.mine'))
            ->assertOk()
            ->assertSee('My Attendance');
    }

    public function testAGuestIsSentToTheLoginPage(): void
    {
        $this->get(route('attendance.mine'))->assertRedirect(route('login'));
    }

    public function testWorkerADoesNotSeeWorkerBsAttendance(): void
    {
        $workerA = User::factory()->worker()->create();
        $workerB = User::factory()->worker()->create();
        Attendance::factory()->for($workerA)->for(Project::factory()->ongoing()->create(['name' => 'Riverside Townhomes']))->onDate('2026-10-19')->create();
        Attendance::factory()->for($workerB)->for(Project::factory()->ongoing()->create(['name' => 'Hillcrest Warehouse']))->onDate('2026-10-19')->create();

        $this->actingAs($workerA);

        Livewire::test(Mine::class)
            ->assertSee('Riverside Townhomes')
            ->assertDontSee('Hillcrest Warehouse');
    }

    public function testTheDefaultRangeIsTheCurrentWeekFromMondayToSunday(): void
    {
        $this->actingAs(User::factory()->worker()->create());

        Livewire::test(Mine::class)
            ->assertSet('from', '2026-10-19')
            ->assertSet('to', '2026-10-25');
    }

    public function testTheDateFilterExcludesAttendanceOutsideTheRange(): void
    {
        $worker = User::factory()->worker()->create();
        $inside = Project::factory()->ongoing()->create(['name' => 'Inside Project']);
        $before = Project::factory()->ongoing()->create(['name' => 'Last Week Project']);
        $after = Project::factory()->ongoing()->create(['name' => 'Next Month Project']);
        Attendance::factory()->for($worker)->for($inside)->onDate('2026-10-20')->create();
        Attendance::factory()->for($worker)->for($before)->onDate('2026-10-18')->create();
        Attendance::factory()->for($worker)->for($after)->onDate('2026-11-02')->create();

        $this->actingAs($worker);

        Livewire::test(Mine::class)
            ->assertSee('Inside Project')
            ->assertDontSee('Last Week Project')
            ->assertDontSee('Next Month Project')
            // Every day is listed, 10 per page: 12 to 21 Oct fits on one page.
            ->set('from', '2026-10-12')
            ->set('to', '2026-10-21')
            ->assertSee('Last Week Project')
            ->assertDontSee('Next Month Project');
    }

    public function testEveryDayOfTheRangeIsListedWithTheRangeTotal(): void
    {
        $worker = User::factory()->worker()->create();
        $projectA = Project::factory()->ongoing()->create(['name' => 'Project A']);
        $projectB = Project::factory()->ongoing()->create(['name' => 'Project B']);

        // Monday: morning on A and afternoon on B, 4.50 + 4.50 hours (PRD 7.1).
        Attendance::factory()->for($worker)->for($projectA)->onDate('2026-10-19')->create();
        Attendance::factory()->for($worker)->for($projectB)->create([
            'work_date' => '2026-10-19',
            'clock_in_at' => '2026-10-19 12:30:00',
            'clock_out_at' => '2026-10-19 17:00:00',
        ]);
        // Tuesday: one morning, plus a void one that is not listed and does not count.
        Attendance::factory()->for($worker)->for($projectA)->onDate('2026-10-20')->create();
        Attendance::factory()->for($worker)->for($projectA)->onDate('2026-10-20')->void()->create([
            'clock_in_at' => '2026-10-20 13:15:00',
            'clock_out_at' => '2026-10-20 14:15:00',
        ]);

        $this->actingAs($worker);

        $component = Livewire::test(Mine::class)
            ->assertSeeHtml('data-test="day-2026-10-19"')
            ->assertSeeHtml('data-test="day-2026-10-25"')
            ->assertDontSee('Day total')
            ->assertSeeHtml('data-test="range-total">13.50</span> h')
            ->assertSee('Monday, Oct 19')
            ->assertSee('7:00 AM')
            ->assertSee('11:30 AM')
            ->assertSee('12:30 PM')
            ->assertSee('5:00 PM')
            ->assertDontSee('1:15 PM')
            ->assertDontSee('Void');

        // All 7 days of this week, newest first: Monday and Tuesday Present, the rest Absent.
        $presence = collect($component->instance()->days->items())
            ->mapWithKeys(fn (array $day) => [$day['date']->toDateString() => $day['present']])
            ->all();
        $this->assertSame([
            '2026-10-25' => false,
            '2026-10-24' => false,
            '2026-10-23' => false,
            '2026-10-22' => false,
            '2026-10-21' => false,
            '2026-10-20' => true,
            '2026-10-19' => true,
        ], $presence);
        $this->assertSame(2, $component->instance()->totals['present_days']);
        // Today is the 21st: only the 21st is absent; the 22nd to the 25th have not happened yet.
        $this->assertSame(1, $component->instance()->totals['absent_days']);
        $component->assertSeeHtml('data-test="presence-none"');
    }

    public function testTheOwnPageShowsNoPesoAmountsAndNoPhotos(): void
    {
        $user = User::factory()->staff()->create();
        Attendance::factory()->for($user)->onDate('2026-10-19')->create([
            'clock_in_photo_path' => 'attendance-photos/2026/10/1-in-a.jpg',
            'clock_out_photo_path' => 'attendance-photos/2026/10/1-out-b.jpg',
        ]);

        $html = $this->actingAs($user)->get(route('attendance.mine'))->assertOk()->getContent();

        $this->assertStringNotContainsString('₱', $html);
        $this->assertStringNotContainsString('360.00', $html);
        $this->assertStringNotContainsString('/photo/in', $html);
        $this->assertStringNotContainsString('/photo/out', $html);
    }

    public function testTheStatusIsPresentOrAbsentLikeAllAttendanceAndNeverSession(): void
    {
        $user = User::factory()->staff()->create();
        Attendance::factory()->for($user)->onDate('2026-10-20')->create();
        Attendance::factory()->for($user)->onDate('2026-10-21')->open()->create();

        $this->actingAs($user)
            ->get(route('attendance.mine'))
            ->assertOk()
            ->assertSeeHtml('data-test="presence-present"')
            ->assertSeeHtml('data-test="presence-absent"')
            ->assertSeeText('Present')
            ->assertSeeText('Absent')
            ->assertDontSeeText('Clocked Out')
            ->assertDontSeeText('session')
            ->assertDontSeeText('Session');
    }

    public function testAWeekWithoutAttendanceShowsPastDaysAsAbsentAndFutureDaysAsADash(): void
    {
        $this->actingAs(User::factory()->worker()->create());

        $component = Livewire::test(Mine::class)
            ->assertSeeHtml('data-test="presence-absent"')
            ->assertDontSeeHtml('data-test="presence-present"')
            ->assertSeeHtml('data-test="range-total">0.00</span> h');

        $this->assertSame(7, $component->instance()->days->total());
        // Monday to today (Wednesday) are absent; Thursday to Sunday show a dash.
        $this->assertSame(3, $component->instance()->totals['absent_days']);
        $component->assertSeeHtml('data-test="presence-none"');
    }

    public function testAReversedOrInvalidRangeIsCorrected(): void
    {
        $this->actingAs(User::factory()->worker()->create());

        Livewire::test(Mine::class)
            ->set('from', '2026-10-25')
            ->set('to', '2026-10-19')
            ->assertSet('from', '2026-10-19')
            ->assertSet('to', '2026-10-25')
            ->set('from', 'not-a-date')
            ->assertSet('from', '2026-10-19');
    }

    public function testDaysArePaginatedWithRowsPerPage(): void
    {
        $worker = User::factory()->worker()->create();
        foreach (range(1, 12) as $day) {
            Attendance::factory()->for($worker)->onDate(sprintf('2026-10-%02d', $day))->create();
        }

        $this->actingAs($worker);

        // Every day of October, newest first; ten days per page by default.
        Livewire::test(Mine::class)
            ->set('from', '2026-10-01')
            ->set('to', '2026-10-31')
            ->assertSet('perPage', 10)
            ->assertSeeHtml('data-test="per-page-select"')
            ->assertSeeHtml('data-test="day-2026-10-31"')
            ->assertSeeHtml('data-test="day-2026-10-22"')
            ->assertDontSeeHtml('data-test="day-2026-10-21"')
            ->assertSeeHtml('data-test="range-total">54.00')
            ->call('gotoPage', 4)
            ->assertSeeHtml('data-test="day-2026-10-01"');
    }

    public function testAttendanceIsShownInATableWithPhoneCards(): void
    {
        $worker = User::factory()->worker()->create();
        Attendance::factory()->for($worker)->onDate('2026-10-19')->create();

        $this->actingAs($worker);

        Livewire::test(Mine::class)
            ->assertSeeHtml('data-flux-table')
            ->assertSeeInOrder(['Date', 'Morning In', 'Morning Out', 'Afternoon In', 'Afternoon Out', 'Worked time', 'Remarks', 'Status'])
            ->assertSeeHtml('data-test="morning-in"')
            ->assertSeeHtml('data-test="worked-hours">4.50 h')
            ->assertSeeHtml('data-test="presence-present"')
            ->assertDontSee('Day total')
            ->assertDontSee('Oct 19 to Oct 25')
            ->assertSeeHtml('md:hidden');
    }
}
