<?php

namespace Tests\Feature;

use App\Livewire\Attendance\Kiosk;
use App\Livewire\MaterialEntries\Create;
use App\Models\Attendance;
use App\Models\Material;
use App\Models\Project;
use App\Models\ProjectMaterialEntry;
use App\Models\User;
use App\Services\MaterialEntryService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-22: the Warehouseman signs in, clocks in and out, sees their own attendance and records material purchases.
 */
class WarehousemanAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A fixed mid-morning time, so "made today" never flips at midnight during a run.
        $this->travelTo(Carbon::parse('2026-11-19 10:00:00', 'Asia/Manila'));
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function pages(): array
    {
        return [
            'Dashboard' => ['/dashboard', 200],
            'Clock In/Out' => ['/clock', 200],
            'My Attendance' => ['/attendance/mine', 200],
            'Material Entries' => ['/material-entries', 200],
            'Record purchase' => ['/material-entries/create', 200],
            'Materials' => ['/materials', 403],
            'Projects' => ['/projects', 403],
            'All Attendance' => ['/attendance', 403],
            'Users' => ['/users', 403],
            'Devices' => ['/devices', 403],
            'System Settings' => ['/system-settings', 403],
            'Reports' => ['/reports', 403],
        ];
    }

    #[DataProvider('pages')]
    public function testAWarehousemanCanOpenOnlyTheirPages(string $url, int $status): void
    {
        // A recent password confirmation, so password.confirm (on /users and /system-settings) does not redirect.
        $this->actingAs(User::factory()->warehouseman()->create())
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get($url)
            ->assertStatus($status);
    }

    public function testAWarehousemanCannotOpenAProjectPage(): void
    {
        $this->actingAs(User::factory()->warehouseman()->create())
            ->get(route('projects.show', Project::factory()->create()))
            ->assertForbidden();
    }

    public function testAWarehousemanCanSignIn(): void
    {
        $warehouseman = User::factory()->warehouseman()->create();

        $this->post(route('login.store'), [
            'username' => $warehouseman->username,
            'password' => 'password',
        ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($warehouseman);
    }

    public function testAWarehousemanRecordsAPurchaseWithTheMarkup(): void
    {
        $warehouseman = User::factory()->warehouseman()->create();
        $project = Project::factory()->ongoing()->create();
        $material = Material::factory()->create(['default_price' => '30.00']);
        $this->actingAs($warehouseman);

        Livewire::test(Create::class)
            ->set('project_id', (string) $project->id)
            ->set('material_id', (string) $material->id)
            ->set('quantity', '100')
            ->assertSet('preview.total', '3600.00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('material-entries.index'));

        $entry = ProjectMaterialEntry::sole();
        $this->assertSame('30.00', $entry->unit_price);
        $this->assertSame('3000.00', $entry->subtotal);
        $this->assertSame('600.00', $entry->markup_amount);
        $this->assertSame('3600.00', $entry->total_cost);
        $this->assertSame($warehouseman->id, $entry->entered_by);
    }

    public function testAWarehousemanMayChangeOnlyTheirOwnEntriesMadeToday(): void
    {
        $warehouseman = User::factory()->warehouseman()->create();
        $service = app(MaterialEntryService::class);

        $own = ProjectMaterialEntry::factory()->create(['entered_by' => $warehouseman->id]);
        $someoneElses = ProjectMaterialEntry::factory()->create();

        $this->travel(-1)->days();
        $ownYesterday = ProjectMaterialEntry::factory()->create(['entered_by' => $warehouseman->id]);
        $this->travel(1)->days();

        $this->assertTrue($service->canChange($warehouseman, $own));
        $this->assertFalse($service->canChange($warehouseman, $someoneElses));
        $this->assertFalse($service->canChange($warehouseman, $ownYesterday->fresh()));
    }

    public function testAWarehousemanCanClockInAtTheKiosk(): void
    {
        Settings::fake(['kiosk_require_login' => '1']); // T-23: sign-in mode
        $warehouseman = User::factory()->warehouseman()->create();
        $project = Project::factory()->ongoing()->create();

        Livewire::test(Kiosk::class)
            ->set('username', $warehouseman->username)
            ->set('password', 'password')
            ->call('verify')
            ->assertHasNoErrors()
            ->set('projectId', (string) $project->id)
            ->call('clockIn')
            ->assertHasNoErrors();

        $this->assertTrue(Attendance::query()->open()->where('user_id', $warehouseman->id)->exists());
    }
}
