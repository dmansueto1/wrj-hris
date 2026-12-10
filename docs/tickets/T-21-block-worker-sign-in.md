# T-21 – Block worker sign-in

**Goal:** a Worker can no longer sign in to the web app: their correct username and password on the sign-in page get the same "These credentials do not match our records." answer as a wrong password, while they keep clocking in and out at the shared kiosk.

**Depends on:** T-04, T-10.1 (both built)

**Current implementation**

- `App\Actions\Fortify\AuthenticateUser::__invoke(Request $request): ?User` finds the user by `username` (lowercased), returns `null` for a wrong password, and throws a `ValidationException` with `auth.inactive` for an inactive user after the password is correct. It is used in two places:
  - `App\Providers\FortifyServiceProvider::configureActions()` → `Fortify::authenticateUsing(new AuthenticateUser)` (the sign-in page);
  - `App\Services\KioskService::verify()` (constructor-injected), which checks kiosk credentials without signing anyone in and then requires `attendance.clock`. **The kiosk must keep working for workers**, so the worker block cannot be added unconditionally inside `AuthenticateUser`.
- When the `authenticateUsing` callback returns `null`, Fortify answers with `auth.failed` and increments `App\Support\Auth\LoginRateLimiter` (key `username|ip`, attempts and minutes from System Settings, shared with the kiosk). So a `null` return already counts as a failed attempt.
- `database/seeders/RolesAndPermissionsSeeder.php`: `ROLE_PERMISSIONS` for `admin`, `staff`, `worker`; `run()` creates missing permissions and calls `syncPermissions()` on every role, so a new permission reaches its roles on the next seed.
- Web middleware group (`bootstrap/app.php`): `UseBuiltAssetsForOtherHosts`, `EnsureUserIsActive`, `AdminStaffIdleTimeout`, `EnsurePasswordChanged`. `App\Http\Middleware\EnsureUserIsActive` is the pattern to copy: it logs out a signed-in user who no longer qualifies, invalidates the session, `abort(419)` on Livewire requests, otherwise redirects to `login`.
- `resources/views/pages/auth/login.blade.php` already links workers to the kiosk (`data-test="kiosk-link"`); it stays.
- `App\Http\Middleware\AdminStaffIdleTimeout` docblock says "Workers keep the normal session lifetime"; after this ticket workers have no web session at all.
- Many existing feature tests sign in as `User::factory()->worker()` to open web pages (e.g. `NavigationTest`, `RouteAuthorizationTest`, `DashboardTest`, `Attendance/ClockScreenTest`, `Attendance/MyAttendanceTest`, `Auth/PasswordChangeTest`, `Auth/IdleTimeoutTest`, `Auth/InactiveSessionTest`, plus the "worker gets 403" cases in Materials, Projects, Users, Devices, MaterialEntries, SystemSettings, AuditLog and pagination tests). These change on purpose with this ticket (see Build).

**Build**

- New permission `app.sign-in` ("Sign in to the web app"):
  - Add it to `RolesAndPermissionsSeeder::ROLE_PERMISSIONS['admin']` and `['staff']`, **not** `['worker']`.
  - Note: on every existing database (local, staging, production) `php artisan db:seed --class=RolesAndPermissionsSeeder` must run right after deploying, or nobody can sign in. Clear the permission cache with it (`run()` already calls `forgetCachedPermissions()`).
- `App\Actions\Fortify\AuthenticateUser`: add a constructor flag `public function __construct(private bool $requireSignInPermission = false) {}`. Order of checks in `__invoke`:
  1. user not found or wrong password → `null`;
  2. `$requireSignInPermission` and `! $user->can('app.sign-in')` → `null` (looks exactly like wrong credentials, even for an inactive worker, so the answer never reveals that the password was right);
  3. inactive → `auth.inactive` (unchanged).
- `FortifyServiceProvider::configureActions()`: `Fortify::authenticateUsing(new AuthenticateUser(requireSignInPermission: true))`. `KioskService` keeps resolving `AuthenticateUser` from the container with the default `false`, so the kiosk is unchanged.
- A worker's sign-in attempt counts toward the lockout exactly like a wrong password (automatic, because the callback returns `null`). The lockout is shared with the kiosk, as today.
- New middleware `App\Http\Middleware\EnsureUserCanSignIn` (copy of `EnsureUserIsActive`), appended to the web group right after `EnsureUserIsActive`: a signed-in user without `app.sign-in` (a worker already signed in, a worker restored by "Remember me", or a user whose role an Admin changed to Worker) is logged out, the session invalidated and the token regenerated; Livewire requests get `abort(419)`; other requests redirect to `login` with **no** error message. Guests and the `/kiosk` page are unaffected.
- `AdminStaffIdleTimeout`: update the docblock only ("Workers cannot sign in (T-21)."); no logic change.
- Update existing tests whose behavior this ticket changes on purpose (this is the intended new behavior, not a weakened assertion):
  - Tests that sign in as a worker only to open a page any user may open (Clock In/Out, My Attendance, Dashboard, change password) switch to `User::factory()->staff()`.
  - `RouteAuthorizationTest`, `NavigationTest` and other "worker gets 403" cases: a signed-in worker now gets a redirect to `/login` (and is signed out) instead of 403; drop worker from menu-visibility data providers or assert the redirect.
  - `RolesAndPermissionsTest`: admin and staff lists include `app.sign-in`; worker stays `attendance.clock`, `attendance.view-own`.
  - Kiosk tests (`KioskTest`, `KioskDutiesTest`) keep using workers and must pass unchanged.

**Acceptance criteria**

- [ ] A worker with the correct username and password on `/login` stays on the sign-in page with "These credentials do not match our records." and is not signed in.
- [ ] An inactive worker with the correct password sees the same "do not match" message (not "inactive").
- [ ] 5 sign-in attempts by a worker with the correct password lock that username + IP for 15 minutes, on the sign-in page and the kiosk alike.
- [ ] The same worker can still verify and Clock In / Clock Out at `/kiosk`.
- [ ] Admin and Staff sign in as before; an inactive Admin or Staff still sees "Your account is inactive. Please contact the administrator."
- [ ] A worker who was signed in before the change, or a user whose role is changed to Worker, is signed out on their next page load and lands on `/login`.
- [ ] After `php artisan db:seed --class=RolesAndPermissionsSeeder`, admin and staff have `app.sign-in` and worker does not.

**Tests**

- Unit: none (no money or hours calculation).
- Feature `tests/Feature/Auth/WorkerSignInTest.php`:
  - `testAWorkerWithTheCorrectPasswordIsRejectedAsIncorrectCredentials` — POST `/login` → session error `username` = `auth.failed`, `assertGuest()`.
  - `testAnInactiveWorkerGetsTheIncorrectCredentialsMessage`.
  - `testAWorkerSignInAttemptCountsTowardTheLockout` — 5 attempts with the correct password, the 6th gets the `auth.lockout` message.
  - `testAdminAndStaffCanStillSignIn` (data provider: admin, staff) → redirected to the dashboard, `assertAuthenticatedAs`.
  - `testAWorkerCanStillClockInAtTheKiosk` — `Livewire::test(Attendance\Kiosk::class)` verify with the worker's credentials, then clock in on an Ongoing project → open attendance exists.
  - `testASignedInWorkerIsSignedOutOnTheNextRequest` — `actingAs(worker)`, GET `/dashboard` → redirect to `/login`, `assertGuest()`.
  - `testAUserChangedToWorkerIsSignedOutOnTheNextRequest` — staff signed in, `syncRoles('worker')`, GET `/attendance/mine` → redirect to `/login`.
  - `testALivewireRequestFromASignedInWorkerGets419`.
- Feature `RolesAndPermissionsTest` (updated data provider): admin, staff, worker permission sets including `app.sign-in` for admin and staff only.
- Feature (permission per role, data provider): GET `/dashboard` — admin 200, staff 200, worker redirected to `/login`; guest redirected to `/login`.

**Verify:** run `php artisan db:seed --class=RolesAndPermissionsSeeder`, then `php artisan test`. In the browser: sign in as a worker → "These credentials do not match our records."; open `/kiosk` with the same credentials and Clock In; sign in as staff and admin normally. Check the sign-in page and kiosk at 375 px.

## Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`
