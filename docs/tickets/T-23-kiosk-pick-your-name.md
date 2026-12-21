# T-23 – Kiosk: pick your name (sign-in optional)

**Goal:** by default, a worker at the kiosk picks their name from a searchable list and clocks in or out without typing a username or password; an Admin can turn "Ask for username and password at the kiosk" on in System Settings to get today's sign-in step back.

**Depends on:** T-10.1 (built), T-14.1 (built), T-11.1 (built), T-10.2 (built), T-21 (built)

**Current implementation**

- `/kiosk` (route `kiosk`, guest-accessible) renders `App\Livewire\Attendance\Kiosk` (layout `layouts::kiosk`) with `resources/views/livewire/attendance/kiosk.blade.php`. Step 1 "Sign in" is a form with `username` and `password` (`wire:submit="verify"`, button `data-test="kiosk-continue-button"`, errors on the `username` key, `data-test="kiosk-credentials-error"`). Step 2 "Clock in or out" shows "Hi, :name", the flagged notice, the open attendance or the project select, and Clock In / Clock Out (with the photo modal when `AttendancePhotos::required()`).
- `Kiosk::verify(KioskService $kiosk)` calls `KioskService::verify($username, $password, $ip)`. That method uses `LoginRateLimiter` (the same "username|ip" lockout as the login page, `login_max_attempts` / `login_lockout_minutes`) and `AuthenticateUser` (active users only), and requires `attendance.clock`. On success the component stores `#[Locked] $verifiedUserId` and `#[Locked] $verifiedAt`.
- `clockIn()` / `clockOut()` call the private `verifiedUser()`. It returns null and goes back to step 1 with "Please enter your username and password again." when the verification is older than `Settings::int('kiosk_verified_seconds')`, the user is gone, or they lost `attendance.clock`. `ensureDeviceAllowed()` blocks a device that is not approved (T-11.1); `startOver()` resets everything; `finish()` resets and dispatches `kiosk-duty-recorded` for `<livewire:attendance.kiosk-duties />`.
- System Settings (T-14.1): every setting is one entry in `App\Support\SettingsCatalog::SETTINGS` (key, label, description, group, type, default). A key without a row in `settings` uses its catalog default, so a new setting needs no migration. `App\Livewire\SystemSettings\Index` and `App\Services\SystemSettingsService` show, validate, save and log every catalog entry; values are read with `App\Support\Settings::bool()`. The Attendance group already has `kiosk_verified_seconds` ("Time to press Clock In or Clock Out after signing in at the kiosk").
- `<x-searchable-select>` (`resources/views/components/searchable-select.blade.php`, Alpine `searchableSelect`) is the searchable dropdown already used on the Reports and All Attendance pages: options `['value', 'label', 'hint']`, search on label and hint, bound to a Livewire property via `model`.
- `User::listName()` ("Dela Cruz, Juan"), `User::scopeActive()`, `KioskService::nameFor()`. Every role has `attendance.clock` and can clock at the kiosk (`KioskTest::testEveryRoleCanClockInAndOutAtTheKiosk`).
- `tests/TestCase.php` fakes `attendance_require_photo` and `attendance_require_approved_device` to '0'. The kiosk tests that use username and password are in `tests/Feature/Attendance/KioskTest.php`, `AttendancePhotoTest.php`, `FlagOpenAttendanceTest.php`, `tests/Feature/Auth/WorkerSignInTest.php`, `AuthenticationTest.php`, `tests/Feature/Devices/DeviceAccessTest.php`, `tests/Feature/SystemSettings/SettingsEffectsTest.php`, `tests/Feature/WarehousemanAccessTest.php`, `tests/Feature/DashboardTest.php` and `tests/Feature/Users/ImportUsersCommandTest.php`.
- Changes: the kiosk gets a second step-1 mode (pick your name), chosen by a new setting whose default is that mode. **This changes the kiosk on the next deploy:** username and password disappear until an Admin turns the setting on.

**Build**

- `SettingsCatalog::SETTINGS`: add, in the Attendance group directly before `kiosk_verified_seconds`:
  - key `kiosk_require_login`, label "Ask for username and password at the kiosk", description "Off: workers pick their name from a list. On: they enter their username and password.", type `bool`, default `'0'`, unit `''`.
- Change the `kiosk_verified_seconds` label to "Time to press Clock In or Clock Out at the kiosk", with the description "After this, the worker picks their name or signs in again." Keep the key, default and limits.
- `KioskService`:
  - Add `selectable(): Collection`: users the kiosk lists. Active (`User::active()`), not archived, with `attendance.clock` (`->permission('attendance.clock')`), ordered by last name then first name, selecting only `id`, `first_name`, `last_name` and `employee_no`. Every role with `attendance.clock` is listed, matching who can clock at the kiosk today.
  - Add `choose(int|string $userId): User`. It finds the user among `selectable()`'s rules: active, not archived, with `attendance.clock`. Otherwise it throws `ValidationException` on `userId` with "Choose your name from the list." The check stays on the server because the browser can send any id. No lockout and no password.
  - Add `requiresLogin(): bool` = `Settings::bool('kiosk_require_login')`.
- `Kiosk` component:
  - Add `public string $userId = ''` (the picked user, '' = none).
  - Add a `#[Computed] employeeOptions()` returning `['value' => id, 'label' => listName(), 'hint' => employee_no]` from `KioskService::selectable()`.
  - Add `choose(KioskService $kiosk)`. It runs `ensureDeviceAllowed()`, refuses with 403 when `requiresLogin()` is on, validates `userId` as required, calls `$kiosk->choose($this->userId)`, then sets `verifiedUserId` / `verifiedAt` and clears `projectId`, exactly like `verify()`. Step 2, `clockIn()`, `clockOut()`, photos, devices and `finish()` are unchanged.
  - `verify()` refuses with 403 when `requiresLogin()` is off, so a stale page cannot use a password in name mode.
  - `verifiedUser()`: the "start again" message is "Please choose your name again." on the `userId` key in name mode, and keeps "Please enter your username and password again." on `username` in sign-in mode.
  - `render()` passes `requiresLogin`.
  - `startOver()` / `finish()` already `reset()` all properties, including `userId`.
- `kiosk.blade.php`, step 1:
  - When `$requiresLogin`, keep today's form unchanged.
  - Otherwise show a form `wire:submit="choose"`:
    - heading "Clock in or out", text "Choose employee to continue."
    - `<x-searchable-select model="userId" :value="$userId" :options="$this->employeeOptions" :placeholder="__('Select employee')" :search-placeholder="__('Search name or employee no.')" :label="__('Select employee')" data-test="kiosk-employee-select" />`
    - the `userId` error as a danger callout (`data-test="kiosk-name-error"`)
    - the same Continue button, `data-test="kiosk-continue-button"`, disabled while `! $wire.userId`
  - The step indicator's first label is "Select employee" in name mode, the field label is "Select employee", and stays "Sign in" in sign-in mode.
  - Name-mode text and controls are at least as large as today's (one-handed, tablet).
  - Never show "session" or "duty" on screen.
  - Update the view's top comment and the `Kiosk` class docblock to describe both modes.
- `tests/TestCase.php` keeps its fakes unchanged, so tests see the real default (name mode). The existing kiosk tests that use username and password (files listed above) turn sign-in mode on with `Settings::fake(['kiosk_require_login' => '1'])` in their `setUp()` or in the test. Only add this line; do not change their assertions.
- No migration, no new permission, no new route.

**Acceptance criteria**

- [ ] System Settings → Attendance shows "Ask for username and password at the kiosk", Off by default (default label "Off"). Turning it on and saving is logged like every other setting.
- [ ] With the setting Off, `/kiosk` shows no Username or Password field, only "Select employee" with a searchable list of active users who can clock. For example "Dela Cruz, Juan" with hint "EMP-0101". Typing "dela" or "0101" filters the list.
- [ ] Picking "Dela Cruz, Juan" and pressing Continue shows "Hi, Juan Dela Cruz". Clock In with an Ongoing project then creates a Clocked In attendance, shows the toast ":name — Clocked In at 7:58 AM" and clears the screen for the next person.
- [ ] Inactive and archived users, and users without `attendance.clock`, are not in the list. Sending their id with `choose` shows "Choose your name from the list." and creates nothing.
- [ ] Continue with no name picked shows an error and does not go to step 2.
- [ ] After `kiosk_verified_seconds` (120 s by default) without pressing Clock In/Out, the kiosk goes back to step 1 with "Please choose your name again."
- [ ] "Not you? Start over" clears the chosen name and returns to step 1.
- [ ] Photo capture (T-10.2) and the approved-device check (T-11.1) work the same in name mode; a device that is not approved still sees only the Request access card.
- [ ] With the setting On, the kiosk works exactly as before: username + password, the same lockout as the login page, and no name list on the page.
- [ ] In name mode, calling `verify` returns 403; in sign-in mode, calling `choose` returns 403.
- [ ] Nobody is logged in to the web app in either mode (`assertGuest()` after clocking).

**Tests**

- Unit: none (no money or hours calculation changes).
- Feature (`tests/Feature/Attendance/KioskPickNameTest.php`, default setting = name mode):
  - The kiosk shows "Select employee", "Choose employee to continue." and `data-test="kiosk-employee-select"`, and no `wire:model="username"` or `wire:model="password"`.
  - The list holds active users with `attendance.clock`, ordered "Abad, Ana" before "Cruz, Ben". It leaves out an inactive user, an archived user, and a user whose role has no `attendance.clock`.
  - `choose` with a valid id goes to step 2 (`verifiedUserId` set, "Hi, …" shown). `clockIn` with an Ongoing project creates one open attendance for that user, resets `userId` and `verifiedUserId`, and leaves the browser a guest.
  - A user with an open attendance sees Clock Out after `choose`, and `clockOut` closes it.
  - `choose` with '' shows an error on `userId`. `choose` with an inactive, archived, no-permission or unknown id shows "Choose your name from the list." and `verifiedUserId` stays null.
  - `choose` older than `kiosk_verified_seconds` (travel 121 s) and then `clockIn` creates nothing and shows "Please choose your name again."
  - `verify` with correct credentials returns 403 in name mode.
  - `choose` on a device that is not approved (`attendance_require_approved_device` = '1') returns 403.
  - With `attendance_require_photo` = '1', clock in without a photo fails and with a photo succeeds, as in `AttendancePhotoTest`.
  - Every role (admin, staff, warehouseman, worker) can be picked and clock in and out, via `#[DataProvider]`.
  - `startOver` clears `userId` and `verifiedUserId`.
- Feature (sign-in mode, `kiosk_require_login` = '1'): the page shows the Username and Password fields and no `kiosk-employee-select`, and `choose` returns 403. The existing `KioskTest` credential tests pass unchanged with the setting on.
- Feature (`SystemSettingsPageTest` / `SettingsStoreTest`): `kiosk_require_login` defaults to false, is listed under Attendance with "Off", and saving it on stores '1' and logs the change. Only an Admin can change it: staff, warehouseman and worker get the page's existing 403 or redirect.

**Verify:** `php artisan test --filter=Kiosk` and `php artisan test tests/Feature/SystemSettings`. In the browser at 375 px and desktop: open http://wrj-hris.test/kiosk, pick a name, clock in and out, and see the entry in "Today's attendance". As Admin, turn "Ask for username and password at the kiosk" on, reload `/kiosk`, and see the username and password form again.

## Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`
