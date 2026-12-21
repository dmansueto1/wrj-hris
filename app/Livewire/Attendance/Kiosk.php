<?php

namespace App\Livewire\Attendance;

use App\Exceptions\Attendance\AttendanceException;
use App\Exceptions\Attendance\ProjectNotOngoingException;
use App\Livewire\Attendance\Concerns\ReadsBrowserLocation;
use App\Livewire\Attendance\Concerns\TakesAttendancePhoto;
use App\Models\Attendance;
use App\Models\Project;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\DeviceService;
use App\Services\KioskService;
use App\Services\UserShiftService;
use App\Support\AttendancePhotos;
use App\Support\Settings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Shared site kiosk at /kiosk (T-10.1). Nobody is logged in to the web app, and the screen clears
 * right after each success. Step 1 has two modes (System Settings "Ask for username and password at
 * the kiosk", T-23): by default the worker picks their name from a list (choose()); with the setting
 * on they enter username and password (verify()). Step 2, clock in or out, is the same in both.
 *
 * @property-read User|null $user
 * @property-read list<array{value: string, label: string, hint: string|null}> $employeeOptions
 * @property-read Attendance|null $openDuty
 * @property-read Collection<int, Project> $projects
 */
#[Layout('layouts::kiosk')]
#[Title('Attendance Kiosk')]
class Kiosk extends Component
{
    use ReadsBrowserLocation;
    use TakesAttendancePhoto;

    public string $username = '';

    public string $password = '';

    /** Name mode (T-23): the id of the person picked from the list, '' while none is picked. */
    public string $userId = '';

    /**
     * The Ongoing project picked for clock-in, as the select's value. Empty (not null) so the
     * "Select project" placeholder is the selected option; with null the browser shows the first
     * project while this stays empty, and the Clock In button stays disabled.
     */
    public string $projectId = '';

    /** The worker whose credentials were just checked. Locked: the browser cannot change it. */
    #[Locked]
    public ?int $verifiedUserId = null;

    #[Locked]
    public ?int $verifiedAt = null;

    /** How step 1 was passed: 'name' (T-23 name mode) or 'login' (username + password). Locked. */
    #[Locked]
    public ?string $verifiedBy = null;

    /**
     * "Request access" on a device that is not approved yet (T-11.1).
     */
    public function requestAccess(DeviceService $devices): void
    {
        $devices->requestAccess(request(), 'kiosk', null);
    }

    /**
     * Step 1: check the username and password. The password is cleared after every attempt.
     */
    public function verify(KioskService $kiosk): void
    {
        $this->ensureDeviceAllowed();
        // A page left open from before the setting changed cannot use the other mode.
        abort_unless($kiosk->requiresLogin(), 403);
        $this->resetErrorBag();

        try {
            $this->validate([
                'username' => ['required', 'string', 'max:50'],
                'password' => ['required', 'string', 'max:255'],
            ]);

            $user = $kiosk->verify($this->username, $this->password, (string) request()->ip());
        } finally {
            $this->password = '';
        }

        $this->verifiedUserId = $user->id;
        $this->verifiedAt = now()->getTimestamp();
        $this->verifiedBy = 'login';
        $this->projectId = '';
    }

    /**
     * Step 1 in name mode (T-23): the picked person goes to step 2, like a correct password does.
     */
    public function choose(KioskService $kiosk): void
    {
        $this->ensureDeviceAllowed();
        abort_if($kiosk->requiresLogin(), 403);
        $this->resetErrorBag();

        $this->validate(['userId' => ['required']], ['userId.required' => __('Choose your name from the list.')]);

        $user = $kiosk->choose($this->userId);

        $this->verifiedUserId = $user->id;
        $this->verifiedAt = now()->getTimestamp();
        $this->verifiedBy = 'name';
        $this->projectId = '';
    }

    public function clockIn(AttendanceService $attendance, mixed $lat = null, mixed $lng = null): void
    {
        $this->ensureDeviceAllowed();
        $user = $this->verifiedUser();

        if ($user === null) {
            return;
        }

        $this->validate(['projectId' => ['required', 'integer'], ...$this->photoRules()], [
            'projectId.required' => __('Choose the project you are working on.'),
            ...$this->photoMessages(),
        ]);

        $project = Project::query()->find($this->projectId);

        $this->attempt(function () use ($attendance, $user, $project, $lat, $lng) {
            if ($project === null) {
                throw new ProjectNotOngoingException;
            }

            [$latitude, $longitude] = $this->location($lat, $lng);

            $duty = $this->withStoredPhoto($user, 'in', fn (?string $photoPath) => $attendance->clockIn($user, $project, $latitude, $longitude, $photoPath));
            app(DeviceService::class)->recordUser(request(), $user);

            $this->finish(__(':name — Clocked In at :time', [
                'name' => KioskService::nameFor($user->first_name, $user->last_name),
                'time' => $duty->clock_in_at->format('g:i A'),
            ]));
        });
    }

    public function clockOut(AttendanceService $attendance, mixed $lat = null, mixed $lng = null): void
    {
        $this->ensureDeviceAllowed();
        $user = $this->verifiedUser();

        if ($user === null) {
            return;
        }

        $this->validate($this->photoRules(), $this->photoMessages());

        $this->attempt(function () use ($attendance, $user, $lat, $lng) {
            [$latitude, $longitude] = $this->location($lat, $lng);

            $duty = $this->withStoredPhoto($user, 'out', fn (?string $photoPath) => $attendance->clockOut($user, $latitude, $longitude, $photoPath));
            app(DeviceService::class)->recordUser(request(), $user);

            $this->finish(__(':name — Clocked Out at :time', [
                'name' => KioskService::nameFor($user->first_name, $user->last_name),
                'time' => $duty->clock_out_at?->format('g:i A') ?? '',
            ]));
        });
    }

    /**
     * "Not you? Start over": clear everything and go back to step 1.
     */
    public function startOver(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    /**
     * The name list in name mode: "Dela Cruz, Juan" with the employee no. as the search hint.
     *
     * @return list<array{value: string, label: string, hint: string|null}>
     */
    #[Computed]
    public function employeeOptions(): array
    {
        return app(KioskService::class)->selectable()
            ->map(fn (User $person) => ['value' => (string) $person->id, 'label' => $person->listName(), 'hint' => $person->employee_no])
            ->values()
            ->all();
    }

    #[Computed]
    public function user(): ?User
    {
        return $this->verifiedUserId ? User::query()->find($this->verifiedUserId) : null;
    }

    /**
     * The signed-in worker's shift today, or null when nobody is signed in or they are Flexible.
     */
    #[Computed]
    public function shiftToday(): ?string
    {
        return $this->user ? app(UserShiftService::class)->todayLabel($this->user) : null;
    }

    /**
     * The verified worker's flagged attendance (T-13), shown as a notice in step 2.
     *
     * @return Collection<int, Attendance>
     */
    #[Computed]
    public function flagged(): Collection
    {
        return $this->user ? app(AttendanceService::class)->flaggedFor($this->user) : new Collection;
    }

    #[Computed]
    public function openDuty(): ?Attendance
    {
        return $this->user ? app(AttendanceService::class)->openSessionFor($this->user) : null;
    }

    /**
     * @return Collection<int, Project>
     */
    #[Computed]
    public function projects(): Collection
    {
        return Project::query()->ongoing()->orderBy('code')->get(['id', 'code', 'name', 'location']);
    }

    public function render(DeviceService $devices): View
    {
        return view('livewire.attendance.kiosk', [
            'deviceState' => $devices->state(request()),
            'device' => $devices->find(request()),
            'displayName' => $this->user ? KioskService::nameFor($this->user->first_name, $this->user->last_name) : null,
            'photoRequired' => AttendancePhotos::required(),
            'requiresLogin' => app(KioskService::class)->requiresLogin(),
        ]);
    }

    /**
     * A device that is not approved only ever sees the approval screen; a tampered request stops here.
     */
    private function ensureDeviceAllowed(): void
    {
        abort_unless(app(DeviceService::class)->state(request()) === DeviceService::STATE_ALLOWED, 403);
    }

    /**
     * The verified (or, in name mode, picked) worker, or null (back to step 1 with a message) when
     * nobody was verified, the verification is older than the kiosk sign-in time in System Settings, or the account is gone.
     */
    private function verifiedUser(): ?User
    {
        $requiresLogin = app(KioskService::class)->requiresLogin();

        // How long a verified worker has to press Clock In / Clock Out (System Settings), and only in
        // the mode they were verified in: a name picked before sign-in was turned on no longer counts.
        $fresh = $this->verifiedAt !== null
            && now()->getTimestamp() - $this->verifiedAt <= Settings::int('kiosk_verified_seconds')
            && $this->verifiedBy === ($requiresLogin ? 'login' : 'name');
        $user = $fresh ? $this->user : null;

        // Re-check on every action: the role may have been removed since the credentials were verified.
        if ($user !== null && ! $user->can('attendance.clock')) {
            $user = null;
        }

        if ($user === null) {
            $this->startOver();

            if ($requiresLogin) {
                $this->addError('username', __('Please enter your username and password again.'));
            } else {
                $this->addError('userId', __('Please choose your name again.'));
            }
        }

        return $user;
    }

    /**
     * Run a clock action and show the service's rule violations as a friendly message.
     */
    private function attempt(callable $action): void
    {
        $this->resetErrorBag('kiosk');

        try {
            $action();
        } catch (AttendanceException $e) {
            $this->addError('kiosk', $e->getMessage());
        } catch (ValidationException $e) {
            $this->addError('kiosk', $e->validator->errors()->first());
        }

        // Close the photo modal either way, so a rule message shows on the page.
        Flux::modal('kiosk-photo-in')->close();
        Flux::modal('kiosk-photo-out')->close();
    }

    /**
     * A clock in/out succeeded: clear the screen for the next worker and refresh the live list.
     */
    private function finish(string $message): void
    {
        $this->reset();
        $this->resetErrorBag();
        unset($this->user, $this->openDuty);

        $this->dispatch('kiosk-duty-recorded');
        Flux::toast(variant: 'success', text: $message, duration: 6000);
    }
}
