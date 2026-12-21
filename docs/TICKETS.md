# WRJ HRIS – Phase 1 Build Tickets

Oct 10, 2026 · @Dems Mansueto

## How to Use These Tickets

Work through the tickets in order, one ticket per Git branch. Each ticket can be pasted into an AI coding assistant in VS Code (Copilot Chat, Claude Code, or similar) or followed by hand; it is done only when every acceptance criterion and test passes.

**Workflow per ticket**

1. Create the branch from the latest `develop`: `git checkout develop && git pull && git checkout -b T-01-baseline-config`
2. Paste the ticket into your assistant using the prompt template below, or follow it yourself.
3. Review the code it writes, then run `php artisan test` and check the screen in the browser.
4. Run `/review` in a new conversation and fix findings until the result is CLEAN or NITS ONLY.

Committing, pushing and merging are done manually by the developer and are not part of any ticket.

**Prompt template for the AI assistant**

```text
You are working on a Laravel + MySQL project (Livewire starter kit, Flux UI, PHPUnit test classes).
Read the project conventions below, then implement this ticket exactly.
Do not build anything outside the ticket's scope.
Write the listed tests first, then the code, and run `php artisan test` until all pass.
When finished, list every file you created or changed.

[PASTE THE CONVENTIONS SECTION]
[PASTE ONE TICKET]
```

**Project conventions (apply to every ticket)**

- Laravel with the Livewire starter kit; build screens with the Livewire and Flux UI patterns already used in the starter kit.
- Livewire components are class-based, never single-file (`⚡*.blade.php`): the class (properties, attributes such as `#[Title]`/`#[Layout]`, actions, `render()`) goes in `app/Livewire/<Area>/<Name>.php`, and its view in `resources/views/livewire/<area>/<name>.blade.php` holds only the markup and fields. Route with `Route::livewire('url', Name::class)`, embed with `<livewire:area.name />`, test with `Livewire::test(Name::class)`.
- Every table is paginated with a "Rows per page" choice of 10 / 25 / 50 / 100, default 10 (`App\Support\Pagination`). In the Livewire component `use App\Livewire\Concerns\WithPerPage;` and `->paginate($this->perPage())`; under the table render `<x-table-footer :paginator="…" />` (rows-per-page select + page links). Do not pass `:paginate` to `<flux:table>`.
- Page design (all authenticated pages; the sign-in pages and the kiosk share the navy `bg-hero-blueprint` band, live greeting/clock and floating card): start with `<x-page-header>` (title, one-line description, actions on the right; the one key action uses `class="btn-accent"`); list pages add a filter toolbar card with `<x-filter-chip>`s and a "Clear filters" link, and the list inside `<x-data-card>` with `<x-empty-state>` when empty (no rows of `<x-stat-card>`s on list pages: stat cards are only on the Dashboard, T-15.1); people show `<x-avatar>`; statuses and roles use `<x-status-badge>`; tables get stacked cards on phones (`md:hidden`); per-row actions go in a `flux:dropdown` menu. Menu items carry a `group` (Time / Operations / Admin) in `App\Support\Navigation`.
- Wording on screen: never show "session" or "duty". One clock-in-to-clock-out period is an "attendance" (an attendance record); its states are "Clocked In" (not yet out) and "Clocked Out". Actions stay "Clock In" / "Clock Out". Code and database names (`attendances`, `$session`, `$duty`, `KioskDuties`, `recentDuties`, PRD wording) stay as they are.
- Business logic lives in `app/Services` or `app/Support`, never in Livewire components or controllers.
- Money and hours are stored as `DECIMAL(…, 2)`. Calculations use whole centavos (integers) with half-up rounding; never use floats for money.
- Timezone `Asia/Manila`. Currency shown as `₱ 1,234.56`.
- Records are soft-deleted (archived), never hard-deleted.
- Roles: `admin`, `staff`, `warehouseman`, `worker` (Spatie permission). Workers cannot sign in; they clock in at the kiosk (T-21). Every route and Livewire action checks permissions.
- Tests are PHPUnit test classes (`class XxxTest extends Tests\TestCase`) with camelCase methods such as `public function testFieldMustReturnNullOrEmpty(): void`, run by `php artisan test` (Pest is only the runner; do not write Pest-style `test()` / `it()` / `expect()` tests). Feature tests `use RefreshDatabase;`. Use `#[DataProvider]` for repeated cases. Unit tests go in `tests/Unit`, feature tests in `tests/Feature`. Use model factories for test data.
- Out of scope for Phase 1: two-factor authentication, passkeys, registration, email verification, native mobile apps, offline mode, payroll.

**Definition of done (every ticket)**

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

**Ticket index**

| ID | Ticket | Epic | Depends on |
| --- | --- | --- | --- |
| T-01 | Baseline config and test setup | Foundation | — |
| T-02 | Roles and permissions | Foundation | T-01 |
| T-03 | Users schema, rate history, admin seeder | Foundation | T-02 |
| T-04 | Login and security hardening | Foundation | T-03 |
| T-05 | App layout and role-based navigation | Foundation | T-04 |
| T-06 | Users masterfile screens | Masterfiles | T-05 |
| T-07 | Projects masterfile | Masterfiles | T-05 |
| T-08 | Materials masterfile | Masterfiles | T-05 |
| T-09 | Attendance table and costing service | Attendance | T-06, T-07 |
| T-10 | Clock in/out screen | Attendance | T-09 |
| T-10.1 | Kiosk clock in/out | Additional | T-10, T-09, T-04 |
| T-10.2 | Photo capture on clock in/out | Additional | T-10.1, T-10 |
| T-11 | Attendance history views | Attendance | T-10, T-10.2 |
| T-11.1 | Approved devices for kiosk and clock in/out | Additional | T-10, T-10.1, T-10.2 |
| T-11.2 | User shift schedule | Additional | T-06 |
| T-11.3 | Count worked time within the shift | Additional | T-11.2, T-09, T-10 |
| T-11.4 | Daily attendance and By employee tabs | Additional | T-11, T-11.1 |
| T-12 | Attendance corrections | Attendance | T-11, T-11.3 |
| T-13 | Flag forgotten clock-outs | Attendance | T-09, T-10, T-10.1 |
| T-14 | Material cost and entries table | Materials & Expenses | T-07, T-08 |
| T-14.1 | System settings page | Additional | T-14, T-13, T-11.1, T-10.2, T-10.1, T-04 |
| T-15 | Material entry screen | Materials & Expenses | T-14 |
| T-15.1 | Dashboard and remove page cards | Additional | T-15, T-13, T-11.4, T-11.1 |
| T-16 | Project running expenses page | Materials & Expenses | T-10, T-15 |
| T-16.1 | Late on attendance tables | Additional | T-11.2, T-11.3, T-11.4, T-14.1 |
| T-17 | Audit log | Audit, Reports & Release | T-12, T-15 |
| T-18 | Reports and exports | Audit, Reports & Release | T-16, T-21, T-22 |
| T-19 | Demo data, QA and release readiness | Audit, Reports & Release | All (incl. T-20, T-21, T-22) |
| T-20 | Roles and permissions screen | Additional | T-02, T-05, T-06, T-17, T-21, T-22 |
| T-21 | Block worker sign-in | Additional | T-04, T-10.1 |
| T-22 | Warehouseman role | Additional | T-21, T-15, T-06 |
| T-23 | Kiosk: pick your name (sign-in optional) | Additional | T-10.1, T-14.1, T-11.1, T-10.2, T-21 |

## Epic 1 – Foundation

These five tickets give you a secure, role-aware app shell that every later feature plugs into.

### T-01 – Baseline config and test setup

**Goal:** the app runs on MySQL in Philippine time, has no public registration or welcome page, and has a working test suite on its own test database.

**Depends on:** nothing

**Build**

- `.env`: `APP_NAME="WRJ HRIS"`, `APP_URL=http://wrj-hris.test`, MySQL database `wrj_hris` with user `wrj_hris`.
- `config/app.php`: `'timezone' => 'Asia/Manila'`.
- Create a MySQL test database `wrj_hris_test` and grant the `wrj_hris` user access.
- `phpunit.xml`: set `DB_CONNECTION=mysql`, `DB_DATABASE=wrj_hris_test`.
- Feature test classes `use RefreshDatabase;`.
- Routes: `/` redirects guests to `/login` and signed-in users to `/clock`. Remove the default welcome page.
- Make sure no registration route, view or "Register" link exists.

**Acceptance criteria**

- [ ] `php artisan test` passes on a fresh clone.
- [ ] `/register` returns 404.
- [ ] Visiting `/` while logged out lands on the login page.

**Tests**

- Feature: `GET /register` returns 404.
- Feature: guest `GET /` redirects to `/login`.
- Unit: `config('app.timezone')` equals `Asia/Manila`.

**Verify:** `php artisan test` and `php artisan route:list | grep register` (should print nothing).

### T-02 – Roles and permissions

**Goal:** three roles exist with exactly the permissions in the PRD, and routes can be protected by permission.

**Depends on:** T-01

**Build**

- Add the `HasRoles` trait to `App\Models\User`; make sure the Spatie migration has run.
- Register the `role`, `permission` and `role_or_permission` middleware aliases in `bootstrap/app.php`.
- `database/seeders/RolesAndPermissionsSeeder.php` creating these permissions and assigning them:

| Permission | admin | staff | worker |
| --- | --- | --- | --- |
| `attendance.clock` | ✓ | ✓ | ✓ |
| `attendance.view-own` | ✓ | ✓ | ✓ |
| `attendance.view-all` | ✓ | ✓ |  |
| `attendance.correct` | ✓ |  |  |
| `users.manage` | ✓ |  |  |
| `projects.manage` | ✓ |  |  |
| `materials.manage` | ✓ | ✓ |  |
| `material-entries.create` | ✓ | ✓ |  |
| `expenses.view` | ✓ | ✓ |  |
| `reports.export` | ✓ | ✓ |  |

- Call the seeder from `DatabaseSeeder`. The seeder must be safe to run twice (`firstOrCreate`).

**Acceptance criteria**

- [ ] After `php artisan db:seed`, the three roles exist with exactly the permissions above.
- [ ] A route using `->middleware('permission:users.manage')` returns 403 for staff and worker.

**Tests**

- Feature (data provider): for each role, the set of permissions equals the table above — no more, no less.
- Feature: running the seeder twice does not create duplicates.

### T-03 – Users schema, rate history and admin seeder

**Goal:** users carry employee number, position, hourly rate and status, and every rate change is saved to a history.

**Depends on:** T-02

**Build**

- Migration on `users`: add `employee_no` (string 30, unique), `first_name` and `last_name` (string 100), `username` (string 50, unique), `position` (nullable), `hourly_rate` (decimal 10,2, default 0), `status` (enum `active`/`inactive`, default `active`), `must_change_password` (boolean, default false), `deleted_at`; make `email` nullable.
- Migration `user_rate_histories`: `user_id` (FK), `hourly_rate` (decimal 10,2), `effective_from` (date), `changed_by` (nullable FK to users), timestamps.
- `User` model: `SoftDeletes`, casts (`hourly_rate` → `decimal:2`), `rateHistories()` relation, `scopeActive()`.
- `App\Services\UserRateService::changeRate(User $user, string $newRate, User $changedBy): void` — in one transaction, updates `hourly_rate` and adds a history row dated today. Does nothing if the rate is unchanged.
- Creating a user also writes the first history row.
- `UserFactory` states: `admin()`, `staff()`, `worker()`, `inactive()`.
- `App\Services\UsernameService`: on create, generates the username from the first letter of the first name plus the last name, lowercase letters only (John Doe → `jdoe`, Juan dela Cruz → `jdelacruz`). If taken (archived users included), append 2, 3, … (`jdoe2`). `name` is kept filled as "First Last".
- `AdminUserSeeder`: creates employee no. `ADM-0001`, username `admin`, role `admin`, with a random strong password printed once in the console and `must_change_password = true`. Does nothing if `ADM-0001` already exists. No password is stored in code or `.env`.

**Acceptance criteria**

- [ ] `php artisan migrate:fresh --seed` creates the roles and one admin `ADM-0001` (username `admin`, role `admin`, `must_change_password` true). Logging in with it is covered by T-04.
- [ ] Changing a rate updates the user and adds exactly one history row.
- [ ] A user can be saved without an email.
- [ ] New users get a username like `jdoe`; a second John Doe gets `jdoe2`.

**Tests**

- Feature: `changeRate` from 80.00 to 90.00 updates the user and adds one history row with `changed_by` set.
- Feature: `changeRate` to the same rate adds no history row.
- Feature: duplicate `employee_no` is rejected by the database.
- Feature: soft-deleted user still exists with `withTrashed()`.
- Feature: John Doe gets `jdoe`; a second John Doe gets `jdoe2`.
- Feature: running `AdminUserSeeder` twice creates one admin and does not change its password.

### T-04 – Login and security hardening

**Goal:** users log in with their username under enforced security rules (lockout, inactive block, forced password change).

**Depends on:** T-03

**Build**

- Change the starter kit's login (the Livewire login component, or Fortify's `authenticateUsing` if the kit uses Fortify) so one field labeled "Username" matches the `username` column only (not email or employee no.).
- Reject inactive users with: "Your account is inactive. Please contact the administrator."
- Rate limit: after 5 failed attempts for the same identifier and IP, lock for 15 minutes and show the minutes remaining.
- `AppServiceProvider`: `Password::defaults()` = at least 4 characters only (no case, number, symbol or breached-password rule; changed 17 Dec 2026).
- Middleware `EnsurePasswordChanged`: if `must_change_password` is true, redirect every page to the change-password screen until the password is changed; then set it to false.
- Middleware `AdminStaffIdleTimeout`: logs out admin and staff after 30 minutes without a request (store last activity in the session). Workers use the normal session lifetime.

**Acceptance criteria**

- [ ] Login works with username `admin` and the password printed by `AdminUserSeeder`.
- [ ] The 6th wrong attempt shows a lockout message.
- [ ] An inactive user cannot log in.
- [ ] A user created with `must_change_password` cannot open any page until they set a new password.

**Tests**

- Feature: login by username succeeds; login by email or employee number fails; wrong password fails.
- Feature: inactive user is rejected with the inactive message.
- Feature: 5 failures then a 6th attempt (even with the correct password) is locked.
- Feature: `must_change_password` user is redirected to the change-password page.
- Feature: a 3-character password like `123` fails validation; `1234` passes.
- Feature: admin is logged out after 31 minutes idle (`$this->travel(31)->minutes()`); a worker is not.

### T-05 – App layout and role-based navigation

**Goal:** after login, each role sees only the menu items it is allowed to use, and every user lands on the clock screen.

**Depends on:** T-04

**Build**

- Use the starter kit's sidebar layout. Menu items, each shown only when the user has the permission:
  - Clock In/Out (`attendance.clock`) → `/clock`
  - My Attendance (`attendance.view-own`) → `/attendance/mine`
  - All Attendance (`attendance.view-all`) → `/attendance`
  - Projects (`expenses.view` or `projects.manage`) → `/projects`
  - Material Entries (`material-entries.create`) → `/material-entries`
  - Materials (`materials.manage`) → `/materials`
  - Users (`users.manage`) → `/users`
  - Reports (`reports.export`) → `/reports`
- Create each route now with a simple placeholder page protected by its permission; later tickets replace the placeholders.
- After login, redirect everyone to `/clock`. Remove the starter kit's dashboard link.
- Show the user's name, employee no. and role in the sidebar user menu.
- `App\Support\Money::format(string $amount): string` → `₱ 1,234.50`.

**Acceptance criteria**

- [ ] A worker sees only Clock In/Out and My Attendance.
- [ ] Staff do not see Users; admin sees everything.
- [ ] Typing a forbidden URL directly returns 403.

**Tests**

- Feature (data provider by role): menu shows and hides the right items.
- Feature: worker `GET /users` returns 403; admin returns 200.
- Feature: after login the user is redirected to `/clock`.
- Unit: `Money::format('1234.5')` returns `₱ 1,234.50`; `Money::format('0')` returns `₱ 0.00`.

## Epic 2 – Masterfiles

These three tickets give the Admin (and Staff, for materials) the screens to manage the people, sites and items everything else refers to.

### T-06 – Users masterfile screens

**Goal:** the Admin can create, edit, deactivate and reset passwords for users, and change hourly rates with a visible history.

**Depends on:** T-05

**Build**

- `/users` list (permission `users.manage`, behind `password.confirm`): columns employee no., name, username, role, position, hourly rate, status; search by name, username or employee no.; filter by role and status; paginated with rows per page (10 / 25 / 50 / 100, default 10).
- Create form: employee no., first name, last name, email (optional), role, position, hourly rate, temporary password. The username is generated (see T-03) and shown after saving. New users get `must_change_password = true`.
- Edit form: same fields except password. A changed hourly rate goes through `UserRateService::changeRate`.
- Rate history table on the edit page: rate, effective from, changed by.
- Actions: Deactivate / Reactivate, Reset password (sets a new temporary password and `must_change_password = true`), Archive (soft delete).
- An Admin cannot deactivate, archive or demote their own account.
- Validation: employee no. required and unique (ignoring the current user); email unique if given; hourly rate between 0 and 99,999.99; password uses `Password::defaults()`.

**Acceptance criteria**

- [ ] Admin creates a worker; the worker logs in and is forced to change the password.
- [ ] Changing a rate from ₱80 to ₱90 shows both rates in the history.
- [ ] A deactivated user cannot log in; reactivating restores access.
- [ ] Staff and workers get 403 on `/users`.

**Tests**

- Feature (Livewire): admin creates a user with role worker; user has the role and `must_change_password = true`.
- Feature: duplicate employee no. shows a validation error.
- Feature: editing the rate creates one history row.
- Feature: admin cannot deactivate themselves.
- Feature: staff gets 403 on `/users`.

### T-07 – Projects masterfile

**Goal:** the Admin manages projects, and only Ongoing projects can be chosen at clock-in.

**Depends on:** T-05

**Build**

- Migration `projects`: `code` (string 30, unique), `name`, `location`, `client_name` (nullable), `start_date` and `end_date` (nullable dates), `budget` (decimal 14,2, nullable), `status` (enum `planning`, `ongoing`, `on_hold`, `completed`; default `planning`), `latitude`/`longitude` (nullable decimal 10,7), timestamps, soft deletes.
- `Project` model with `scopeOngoing()`, casts, factory with states for each status.
- `/projects` list: Admin (`projects.manage`) sees Create/Edit/Archive; Staff (`expenses.view`) sees the list read-only. Search by code or name; filter by status.
- Create/edit form with validation: code required, unique, saved in uppercase; end date on or after start date; budget 0 or more.
- Status badge colors: planning gray, ongoing green, on hold amber, completed blue.
- Each row links to `/projects/{project}` (placeholder until T-16).

**Acceptance criteria**

- [ ] Admin creates, edits and archives a project.
- [ ] Staff can view the list but see no edit buttons, and get 403 on the create URL.
- [ ] `Project::ongoing()` returns only Ongoing projects.

**Tests**

- Feature: admin creates a project; code `abc-01` is saved as `ABC-01`.
- Feature: end date before start date fails validation.
- Feature: staff gets 403 on create; worker gets 403 on `/projects`.
- Unit/Feature: `ongoing()` scope excludes planning, on hold and completed projects.

### T-08 – Materials masterfile

**Goal:** Admin and Staff maintain a list of materials with units and default prices for faster material entry.

**Depends on:** T-05

**Build**

- Migration `materials`: `code` (string 30, unique), `name`, `unit`, `default_price` (decimal 12,2), `status` (enum `active`/`inactive`), timestamps, soft deletes.
- Units offered in a dropdown: pcs, bags, cu.m, kg, m, L, sheets, sets.
- `Material` model with `scopeActive()` and a factory.
- `/materials` (permission `materials.manage`): list with search, create, edit, deactivate, archive.
- Validation: code required and unique; default price 0 or more.

**Acceptance criteria**

- [ ] Staff and Admin can create "Hollow blocks 4"" with unit pcs and default price ₱30.00.
- [ ] Inactive materials do not appear when recording material entries (checked in T-15).
- [ ] Workers get 403.

**Tests**

- Feature: staff creates a material; it appears in the list.
- Feature: duplicate code fails validation; negative price fails validation.
- Feature: worker gets 403 on `/materials`.

## Epic 3 – Attendance

This is the heart of Phase 1: multiple clock in/out sessions per day, each costed exactly and charged to the project it was worked on.

### T-09 – Attendance table and costing service

**Goal:** a tested service that opens and closes sessions safely and computes hours and labor cost to the exact centavo.

**Depends on:** T-06, T-07

**Build**

- `App\Support\Costing\LaborCost::forMinutes(int $minutes, string $hourlyRate): array` returning `['hours' => '4.50', 'cost' => '360.00']`.
  - Convert the rate to centavos; `cost_centavos = intdiv(minutes × rate_centavos + 30, 60)` (half-up).
  - `hours_hundredths = intdiv(minutes × 100 + 30, 60)`.
  - Cost is always computed from exact minutes, never from the rounded hours.
- Migration `attendances`: `user_id`, `project_id` (FKs), `work_date` (date), `clock_in_at`, `clock_out_at` (nullable datetime), `hourly_rate` (decimal 10,2), `minutes_worked` (nullable unsigned int), `hours_worked` (nullable decimal 6,2), `labor_cost` (nullable decimal 12,2), `status` (enum `open`, `closed`, `adjusted`, `flagged`, `void`; default `open`), `clock_in_lat`, `clock_in_lng`, `clock_out_lat`, `clock_out_lng` (nullable decimal 10,7), `adjusted_by` (nullable FK), `adjustment_reason` (nullable string), timestamps. Indexes: `(user_id, status)`, `(user_id, work_date)`, `(project_id, status)`.
- `Attendance` model: relations `user`, `project`, `adjustedBy`; scopes `open()` and `counted()` (status `closed` or `adjusted`).
- `App\Services\AttendanceService`:
  - `clockIn(User $user, Project $project, ?float $lat = null, ?float $lng = null): Attendance` — inside a transaction with `lockForUpdate`; rejects if the user already has an `open` session, if the project is not Ongoing, or if the user is inactive. Saves `work_date = today`, `clock_in_at = now()` (seconds set to 0), and `hourly_rate` copied from the user.
  - `clockOut(User $user, ?float $lat = null, ?float $lng = null): Attendance` — locks the open session, sets `clock_out_at = now()` (seconds 0), computes `minutes_worked`, then `hours_worked` and `labor_cost` via `LaborCost`, status `closed`.
  - Throw clear domain exceptions: `AlreadyClockedInException`, `NotClockedInException`, `ProjectNotOngoingException`.
- `Project::laborTotal(): string` = sum of `labor_cost` of `counted()` sessions.

**Acceptance criteria**

- [ ] All PRD section 10.2 labor cases pass.
- [ ] Two quick clock-in calls create only one session.
- [ ] Changing a user's rate while they are clocked in does not change the open session's rate.

**Tests**

- Unit (data provider): `LaborCost::forMinutes` — 270 min @ 80.00 → 4.50 / 360.00; 260 @ 80.00 → 4.33 / 346.67; 1 @ 75.00 → 0.02 / 1.25; 0 @ 80.00 → 0.00 / 0.00; 480 @ 95.50 → 8.00 / 764.00.
- Feature: clock in at 7:00, clock out at 11:30 (`$this->travelTo(...)`) → 270 minutes, 4.50 hours, ₱360.00, status closed.
- Feature: clock in twice without clocking out throws `AlreadyClockedInException`.
- Feature: clock out with no open session throws `NotClockedInException`.
- Feature: clock in to a Completed project throws `ProjectNotOngoingException`.
- Feature: morning on Project A and afternoon on Project B → each project's `laborTotal()` is ₱360.00.
- Feature: rate changed to 90.00 while clocked in → the session still uses 80.00.
- Feature: overnight 22:00 to 06:00 next day → 480 minutes; `work_date` is the clock-in date.

### T-10 – Clock in/out screen

**Goal:** a worker on a phone can clock in to a project or clock out in under 30 seconds, and see today's sessions.

**Depends on:** T-09

**Build**

- Livewire page at `/clock` (permission `attendance.clock`), the home page for everyone.
- Not clocked in: a dropdown of Ongoing projects ("CODE · Name"; on phones the device's own picker scrolls, so many projects are fine) and a "Clock In" button.
- Clocked in: the project name, clock-in time, a running elapsed time (Alpine, updates every minute) and a large "Clock Out" button with a confirm step.
- After clock-out: a success message with start time, end time and hours.
- "Today" panel: each of today's sessions (project, in, out, hours) and the total hours for the day.
- Location: request browser geolocation on clock in/out; if denied or unavailable, continue without it.
- Buttons are full width and 48 px tall (same as the kiosk); disable them while saving (`wire:loading`).
- Show friendly messages for the service exceptions from T-09.

**Acceptance criteria**

- [ ] On a 375 px wide screen, clock in and clock out work without zooming or horizontal scrolling.
- [ ] Two sessions in one day show in the Today panel with the correct total.
- [ ] Projects that are not Ongoing are not listed.

**Tests**

- Feature (Livewire): not clocked in → sees Ongoing projects only and a Clock In button.
- Feature: selecting a project and clicking Clock In creates an open session.
- Feature: clocked in → sees Clock Out; clicking it closes the session.
- Feature: submitting a non-Ongoing project ID (tampered request) shows an error and creates nothing.
- Feature: two 270-minute sessions today → Today panel shows total 9.00 hours.

### T-11 – Attendance history views


**Goal:** workers see their own hours; Admin and Staff see everyone's attendance with labor cost and the clock-in/out photos.

**Depends on:** T-10, T-10.2 (photo columns and the `attendance.photo` route). Attendance recorded at the kiosk (T-10.1) is stored as ordinary `attendances` rows and needs nothing extra.

**Build**

- On screen, a clock-in-to-clock-out period is an "attendance" (one attendance record), never a "session" (CLAUDE.md wording rule); "Clock In" / "Clock Out" stay for the actions.
- `/attendance/mine` (permission `attendance.view-own`): date range filter (default: current week, Monday to Sunday), attendance grouped by day with project, in, out, worked time and status, plus a "Total" row with the range's total hours under the Worked time column. Workers do not see peso amounts or photos.
- `/attendance` (permission `attendance.view-all`): filters for date range, user, project and status; columns date, name, project, in, out, worked time, rate, labor cost, photos, status; a "Total" row with the labor cost over all filtered attendance records (not just the current page), and the total hours in the stat cards; paginated with rows per page (10 / 25 / 50 / 100, default 10).
- Photos column: small round thumbnails of the clock-in and clock-out photos loaded from `route('attendance.photo', [$attendance, 'in'|'out'])` (`loading="lazy"`); clicking a thumbnail opens it full size in a modal. An attendance record without a photo shows a muted "No photo" placeholder; a Clocked In row shows only the clock-in photo.
- Worked time: completed attendance shows its hours with the unit (`4.50 h`); a Clocked In record shows a live running time from its clock-in, to the second (`2h 05m 09s`).
- Status badges with on-screen labels: open "Clocked In" green, closed "Clocked Out" gray (the same colors as the clock screens and kiosk), adjusted "Adjusted" purple, flagged "Flagged" red, void "Void" gray (struck through).

**Acceptance criteria**

- [ ] A worker only ever sees their own attendance, and never sees photos or peso amounts.
- [ ] Totals in `/attendance` match the sum of the filtered rows, excluding void attendance records.
- [ ] Admin and Staff see the clock-in and clock-out photo thumbnails for each attendance record, and can open them full size.
- [ ] No screen in this ticket shows the word "session".

**Tests**

- Feature: worker A does not see worker B's attendance records on `/attendance/mine`.
- Feature: worker gets 403 on `/attendance`; staff gets 200; admin gets 200.
- Feature: date filter excludes attendance outside the range.
- Feature: totals row equals the sum of the counted attendance records shown, across all pages of the filtered result.
- Feature: an attendance record with `clock_in_photo_path` and `clock_out_photo_path` set shows both thumbnails linking to `attendance.photo` with `in` and `out`; an attendance record without photos shows "No photo".
- Feature: `/attendance/mine` contains no `attendance.photo` links.
- Feature: open and closed attendance records show "Clocked In" and "Clocked Out"; neither page shows the text "session" (`assertDontSeeText`).

### T-12 – Attendance corrections

**Goal:** the Admin can fix mistakes, and every fix recalculates labor cost and records who changed it and why.

**Depends on:** T-11, T-11.3

**Build**

- `App\Services\AttendanceCorrectionService` with:
  - `setClockOut(Attendance $a, Carbon $clockOut, string $reason, User $admin)`
  - `changeTimes(Attendance $a, Carbon $in, Carbon $out, string $reason, User $admin)`
  - `changeProject(Attendance $a, Project $project, string $reason, User $admin)`
  - `split(Attendance $a, Carbon $at, string $reason, User $admin)` — ends the session at `$at` and creates a second session from `$at` to the original clock-out with the same project and rate.
  - `void(Attendance $a, string $reason, User $admin)`
- Every change: recompute minutes, hours and labor cost with `LaborCost` using the session's saved `hourly_rate`, counting only the minutes inside the attendance's saved `shift_windows` with `ShiftMinutes::counted()` (T-11.3; Flexible counts every minute); set `status = adjusted` (or `void`), `adjusted_by` and `adjustment_reason`.
- Validation: reason required (at least 10 characters); clock-out after clock-in; no time in the future; no overlap with the same user's other non-void sessions.
- UI: a "Correct" button on each `/attendance` row (permission `attendance.correct`, behind `password.confirm`) opening a modal with the five actions.

**Acceptance criteria**

- [ ] Moving a session from Project A to B moves its labor cost between the two project totals.
- [ ] A voided session no longer counts toward any total.
- [ ] Staff and workers cannot open the correction modal or call the actions.

**Tests**

- Feature: setting clock-out 11:30 on a flagged session that started at 7:00 → ₱360.00 at ₱80/hr, status adjusted.
- Feature: change project moves ₱360.00 from Project A's total to Project B's.
- Feature: split a 7:00–17:00 session at 12:00 → two sessions of 300 minutes each.
- Feature: missing reason fails validation; overlapping times fail validation.
- Feature: void excludes the session from `laborTotal()`.
- Feature: staff calling the Livewire action gets 403.

### T-13 – Flag forgotten clock-outs

**Goal:** attendance records left open (Clocked In) for more than 12 hours are flagged automatically so the Admin can correct them, and they do not block the worker.

**Depends on:** T-09, T-10, T-10.1 (the kiosk notice)

**Build**

- Artisan command `attendance:flag-open`: sets `status = flagged` for `open` attendance records whose `clock_in_at` is more than 12 hours ago.
- Schedule it hourly in `routes/console.php`.
- A flagged attendance record does not count as open, so the worker can clock in again.
- On screen, never say "session" (CLAUDE.md wording rule): a clock-in-to-clock-out period is an "attendance" (one attendance record).
- `/clock` shows an amber banner when the user has a flagged attendance record: "You have an attendance from {date} that was not clocked out. Your admin will correct it."
- The kiosk (`/kiosk`, T-10.1) shows the same notice in step 2, after the worker's username and password are verified.
- `/attendance` shows a "Needs correction (N)" link that filters to flagged attendance records.
- Note for deployment: the server needs the cron entry `* * * * * php artisan schedule:run`.

**Acceptance criteria**

- [ ] An attendance record open 13 hours is flagged after the command runs; one open 11 hours is not.
- [ ] The worker with a flagged attendance record can clock in again, on `/clock` and at the kiosk.

**Tests**

- Feature: travel 13 hours, run the command → flagged; travel 11 hours → still open.
- Feature: running the command twice changes nothing the second time.
- Feature: a user with a flagged attendance record can `clockIn` successfully.
- Feature: `/clock` shows "You have an attendance from {date} that was not clocked out. Your admin will correct it." for a user with a flagged attendance record, and no visible "session" text (`assertDontSeeText`).
- Feature: the kiosk shows the same notice in step 2 for a verified worker with a flagged attendance record.
- Feature: the scheduler lists `attendance:flag-open` as hourly.

## Epic 4 – Materials and Expenses

These tickets add material costs with the 20% markup and bring labor and materials together into each project's running expenses.

### T-14 – Material cost and entries table

**Goal:** a tested calculation for material cost with markup, and material entries that store their amounts and markup rate permanently.

**Depends on:** T-07, T-08

**Build**

- Migration `settings` (`key` string primary, `value` string) and `App\Support\Settings::get(string $key, ?string $default = null)`; seed `material_markup_rate = 0.20`.
- `App\Support\Costing\MaterialCost::compute(string $unitPrice, string $quantity, string $markupRate): array` returning `subtotal`, `markup`, `total` as 2-decimal strings.
  - Work in integers: price in centavos, quantity in hundredths, markup rate in ten-thousandths.
  - `subtotal = intdiv(price_centavos × qty_hundredths + 50, 100)`; `markup = intdiv(subtotal × rate_ten_thousandths + 5000, 10000)`; `total = subtotal + markup`.
- Migration `project_material_entries`: `project_id`, `material_id` (FKs), `entry_date` (date), `quantity` (decimal 12,2), `unit_price` (decimal 12,2), `markup_rate` (decimal 5,4), `subtotal`, `markup_amount`, `total_cost` (decimal 14,2), `remarks` (nullable), `entered_by` (FK users), timestamps, soft deletes. Index `(project_id, entry_date)`.
- `ProjectMaterialEntry` model: on `saving`, if `markup_rate` is empty copy it from the setting, then fill `subtotal`, `markup_amount` and `total_cost` from `MaterialCost`.
- `Project::materialsTotal(): string` and `Project::runningExpenses(): string` (labor total + materials total, added in centavos).

**Acceptance criteria**

- [ ] All PRD section 10.3 material cases pass.
- [ ] Changing the markup setting to 0.25 does not change existing entries.

**Tests**

- Unit (data provider): `MaterialCost::compute` — 30.00 × 100 @ 0.20 → 3,000.00 / 600.00 / 3,600.00; 12.50 × 3.5 → 43.75 / 8.75 / 52.50; 0.33 × 3 → 0.99 / 0.20 / 1.19.
- Feature: saving an entry fills subtotal, markup and total.
- Feature: entry saved at 0.20, setting changed to 0.25, entry still totals ₱3,600.00; a new entry uses 0.25.
- Feature: a project with ₱360.00 labor and ₱3,600.00 materials has `runningExpenses()` = ₱3,960.00.

### T-15 – Material entry screen

**Goal:** Staff record material purchases per project and see the 20% markup and total before saving.

**Depends on:** T-14

**Build**

- `/material-entries` (permission `material-entries.create`): list with filters for project, material and date range; columns date, project, material, quantity + unit, unit price, subtotal, markup, total, entered by; totals row; paginated with rows per page (10 / 25 / 50 / 100, default 10).
- Create form: entry date (default today, no future dates), project (Ongoing and On hold only), material (active only; selecting it fills unit price with the default price, still editable), quantity (more than 0), unit price (0 or more), remarks.
- Live preview below the form, computed on the server with `MaterialCost`: subtotal, markup (20%), total.
- Editing and archiving: Admin can change any entry; Staff can change only their own entries made today.

**Acceptance criteria**

- [ ] Entering hollow blocks, 100 pcs at ₱30.00 previews ₱3,000.00 / ₱600.00 / ₱3,600.00, and saves the same.
- [ ] Inactive materials and Completed projects cannot be chosen.
- [ ] Workers get 403.

**Tests**

- Feature (Livewire): preview shows the three amounts for 100 × ₱30.00.
- Feature: saving creates an entry with `entered_by` = the current user.
- Feature: quantity 0 and a future date fail validation.
- Feature: inactive material ID submitted directly fails validation.
- Feature: staff cannot edit another user's entry or their own entry from yesterday; admin can.
- Feature: worker gets 403 on `/material-entries`.

### T-16 – Project running expenses page

**Goal:** for any project, Admin and Staff see labor, materials and running expenses, with breakdowns and budget usage.

**Depends on:** T-10, T-15

**Build**

- `App\Services\ProjectExpenseService` with aggregate queries (SUM and GROUP BY in SQL, never loading every row): totals, labor by worker, labor by date, materials by item, materials by date — each accepting an optional date range.
- `/projects/{project}` (permission `expenses.view`): summary cards for labor total, materials total and running expenses; if a budget is set, a progress bar showing percentage used (amber at 80% or more, red at 100% or more).
- Tabs: Labor by worker (name, hours, cost), Labor by date, Materials by item (quantity, unit, total), Materials by date.
- A date range filter applies to the cards and all tabs.
- Add a "Running expenses" column to the `/projects` list.
- Only `closed` and `adjusted` sessions count; open, flagged and void sessions are excluded.

**Changes during build (agreed with the product owner)**

- The three totals are a panel, not `<x-stat-card>`s (stat cards stay Dashboard-only, T-15.1): Running expenses is a navy hero tile with the budget bar; Labor and Materials sit beside it with their share of running expenses (`ProjectExpenseService::shares()`, one decimal, half-up).
- From / To default to the project's start date until today (`ProjectExpenseService::defaultRange()`); no default when the project has no start date or starts after today. "Clear filters" returns to the default.
- Admin Dashboard: an "Expenses" row with "Expenses this month" (all projects, 1st of the month to today, `overallTotals()`) and "Projects near budget" (projects at 80% or more of budget, with how many are over 100%, `budgetWatch()`), linking to `/projects?budget=watch`.
- Projects list: a Budget filter ("80% or more used", "Over budget"), computed in SQL by `ProjectExpenseService::whereBudgetUsedAtLeast()`.
- `/projects/{project}` requires `expenses.view` (Admin and Staff).

**Acceptance criteria**

- [ ] A project with ₱360.00 labor and ₱3,600.00 materials shows running expenses ₱3,960.00.
- [ ] With a budget of ₱10,000.00, the bar shows 39.6% used.
- [ ] Workers get 403.

**Tests**

- Feature: running expenses equal labor + materials exactly.
- Feature: open, flagged and void sessions are not included in labor.
- Feature: budget percentage is 39.6 for ₱3,960.00 of ₱10,000.00.
- Feature: labor by worker shows the right hours and cost per worker.
- Feature: date filter changes the totals.
- Feature: worker gets 403 on `/projects/{project}`.

## Epic 5 – Audit, Reports and Release

The last three tickets make every sensitive change traceable, give the client exportable reports, and get the app ready for go-live.

### T-17 – Audit log

**Goal:** every attendance correction, rate change and material entry change records who did it, when, what changed and why.

**Depends on:** T-12, T-15

**Build**

- Run the spatie/laravel-activitylog migration.
- `AttendanceCorrectionService`: log each action with `activity()->performedOn($attendance)->causedBy($admin)` and properties `old`, `new` and `reason`; the description names the action (e.g. "Changed project").
- `UserRateService::changeRate`: log old rate, new rate and who changed it.
- `ProjectMaterialEntry`: use the `LogsActivity` trait for updates and archives (log only changed fields).
- `User`: log changes to role, status and hourly rate. Never log `password` or `remember_token`.
- A "History" panel (Admin only) on the attendance correction modal, the user edit page and the material entry edit form, listing date/time, user, action, old → new and reason.

**Acceptance criteria**

- [ ] After moving a session from Project A to B, its History shows the Admin's name, the time, A → B and the reason.
- [ ] Passwords never appear in the activity log table.

**Tests**

- Feature: change project creates one activity with the causer, old and new `project_id`, and the reason.
- Feature: rate change from 80.00 to 90.00 is logged with both values.
- Feature: updating a material entry quantity is logged; creating one entry by Staff is attributed to Staff.
- Feature: resetting a user's password writes no password data to `activity_log`.
- Feature: staff cannot see the History panel.

### T-18 – Reports and exports

**Goal:** Admin and Staff download attendance and project expense reports in Excel and PDF, with totals matching the screens exactly.

**Depends on:** T-16, T-21, T-22

**Build**

- `/reports` (permission `reports.export`) with two reports:
  1. **Attendance report** — filters: date range (required), user, project. Rows: date, employee no., name, project, in, out, hours, rate, labor cost, status; subtotal per employee per day; grand totals.
  2. **Project expense report** — filters: project (required), date range. Contents: summary (labor, materials, running expenses, budget used), labor by worker, materials list with markup.
- Excel: `App\Exports\AttendanceReportExport` and `ProjectExpenseReportExport` (maatwebsite/excel). Amounts are numeric cells with the `#,##0.00` format, not text.
- PDF: Blade views in `resources/views/reports/pdf` rendered with dompdf; A4 (attendance in landscape); header with company name, report title, filters used and generated date/time (Manila); page numbers.
- File names include the filters, e.g. `attendance_2026-10-01_to_2026-10-31.xlsx`, `project-ABC-01_expenses.pdf`.
- Report numbers come from the same `ProjectExpenseService` and attendance queries used on screen.
- Void sessions are excluded; open and flagged sessions are listed but not totaled.

**Acceptance criteria**

- [ ] Both reports download in both formats and open correctly in Excel and a PDF viewer.
- [ ] Totals in the files equal the totals on `/attendance` and `/projects/{project}` for the same filters.
- [ ] Warehousemen (T-22, no `reports.export`) get 403; workers cannot sign in (T-21) and are sent to `/login`.

**Tests**

- Feature: `Excel::fake()`; requesting the attendance export asserts the download with the expected file name.
- Feature: the export collection has one row per counted session in the date range and none outside it.
- Feature: PDF endpoint responds with `application/pdf`.
- Feature: project report grand total equals `runningExpenses()` for the same project and range.
- Feature (data provider): on `/reports` and on each export URL — admin 200, staff 200, warehouseman 403, a signed-in worker redirected to `/login` (T-21), guest redirected to `/login`.

### T-19 – Demo data, QA and release readiness

**Goal:** realistic demo data for the client walkthrough, a fully green test suite, and a checked production setup.

**Depends on:** all previous tickets, including T-20, T-21 and T-22 (build T-19 last)

**Build**

- `DemoDataSeeder` (refuses to run when `APP_ENV=production`): 1 admin, 2 staff, 1 warehouseman (T-22), 10 workers with rates from ₱70 to ₱120 (workers clock in only at the kiosk, T-21), 3 Ongoing projects and 1 Completed, 15 materials, 2 weeks of morning and afternoon sessions (some workers switching projects mid-day), material entries on each project, and one flagged session.
- Coverage: install PCOV (or use Xdebug) and run `php artisan test --coverage --min=70`.
- Smoke test: as Admin, every main page returns 200.
- Production checklist in `README.md`: `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, `php artisan migrate --force`, `php artisan optimize`, `npm run build`, cron `* * * * * php artisan schedule:run`, `php artisan db:seed --class=RolesAndPermissionsSeeder --force` after every deploy that adds a permission or role (without `app.sign-in`, T-21, nobody can sign in), daily database backup, default admin password changed.

**Acceptance criteria**

- [ ] `php artisan migrate:fresh --seed --seeder=DemoDataSeeder` builds a complete demo in one command.
- [ ] All tests pass and coverage meets PRD section 10.1 (at least 90% for `app/Support/Costing` and `app/Services`, 70% overall).
- [ ] Manual UAT passes: at the kiosk (`/kiosk`) on a phone or site tablet, a worker clocks in to Project A, out for lunch, in to Project B, out; the same worker's correct password on `/login` is rejected as incorrect credentials; Staff record hollow blocks 100 × ₱30; the warehouseman signs in and records a material purchase; Admin corrects a flagged session; project pages and exports show the expected amounts.

**Tests**

- Feature: `DemoDataSeeder` runs on a fresh database without errors and creates one user of each role (admin, staff, warehouseman) plus 10 workers.
- Feature: `DemoDataSeeder` throws when the environment is production.
- Feature (data provider of routes): admin gets 200 on `/clock`, `/attendance`, `/attendance/mine`, `/projects`, `/materials`, `/material-entries`, `/users`, `/reports`.

## Additional Tickets

### T-10.1 – Kiosk clock in/out

**Goal:** workers clock in and out every day on a shared site tablet at `/kiosk`, without logging in to the system, by entering their username and password; the screen clears for the next worker right after each success, and a live list of today's latest attendance lets each worker confirm their own entry.

**Depends on:** T-10 (built on branch `feat/attendance`, not yet on `develop`), T-09, T-04

**Current implementation**

- `App\Services\AttendanceService::clockIn(User $user, Project $project, ?float $lat, ?float $lng)` and `clockOut(User $user, ?float $lat, ?float $lng)` open and close an attendance record in a transaction that locks the user's row, and throw `AlreadyClockedInException`, `NotClockedInException`, `ProjectNotOngoingException` and `InactiveUserException` (all extend `App\Exceptions\Attendance\AttendanceException` with user-safe messages). `openSessionFor(User $user)` returns the open attendance. Reuse all of them unchanged.
- `App\Actions\Fortify\AuthenticateUser` checks a username (lowercased) and password and returns the `User`, returns `null` for wrong credentials, and throws a `ValidationException` with `auth.inactive` for an inactive user. Reuse it to verify kiosk credentials.
- `App\Support\Auth\LoginRateLimiter` (bound in `FortifyServiceProvider`) locks a username + IP for 15 minutes after 5 failures; its key is built from the `username` input and the IP, so kiosk failures and login-page failures share one lockout. The lockout message is `auth.lockout` (`App\Http\Responses\LockoutResponse`).
- `App\Livewire\Attendance\Clock` + `resources/views/livewire/attendance/clock.blade.php` (T-10) hold the patterns to reuse: the Ongoing project picker (search box + large radio cards, `has-checked:` highlight), the 56 px full-width buttons, and the browser-location helper (`locate()` with a 5 s timeout, nulls when denied).
- `Attendance` model: `open()` and `counted()` scopes, `project()` relation including archived projects, `STATUS_*` constants. `User::roleLabel()`, `User::initials()`, `<x-avatar>`.
- Every role has `attendance.clock` (`RolesAndPermissionsSeeder`). No new permission is needed.
- Wording rule (CLAUDE.md): on screen a clock-in-to-clock-out period is an "attendance" ("Clocked In" / "Clocked Out"), never a "session"; "Clock In" / "Clock Out" stay for the actions.

**Build**

- Route `GET /kiosk` (name `kiosk`) → `App\Livewire\Attendance\Kiosk`, in the `web` group but **without** `auth`; it works whether or not someone is logged in on the device and never logs anyone in. Not added to the sidebar menu.
- New layout `resources/views/layouts/kiosk.blade.php`: full-screen, light theme, navy top bar with the WRJ88 logo (`<x-app-logo-icon />`), "Attendance Kiosk", today's date and a large live clock (Asia/Manila, Alpine, every second). No sidebar, no user menu.
- `App\Services\KioskService` (business logic stays out of the component):
  - `verify(Request $request, string $username, string $password): User` — uses `LoginRateLimiter` (`tooManyAttempts` → throw with the `auth.lockout` message and minutes remaining; `increment` on a wrong password; `clear` on success) and `AuthenticateUser`; throws for wrong credentials (`auth.failed`), an inactive user (`auth.inactive`) and a user without `attendance.clock`. A user with `must_change_password = true` **may** use the kiosk.
  - `recentDuties(int $limit = 10): Collection` — today's latest clock events across all users, newest first: one row per clock-in (`clock_in_at`, type "Clocked In") and one per clock-out (`clock_out_at`, type "Clocked Out") of non-void attendances, counting only events whose time is today (so an overnight attendance's morning clock-out is listed even though its work_date is yesterday); each row has the display name, project name, type and time.
  - `displayName(User $user): string` — the full name, first and last ("Juan Dela Cruz").
- `App\Livewire\Attendance\Kiosk` + `resources/views/livewire/attendance/kiosk.blade.php`, a two-step flow:
  1. **Identify:** large Username and Password fields and a "Continue" button. On submit, call `KioskService::verify`. Errors show in the red callout above the fields (wrong credentials, lockout with minutes remaining, inactive). The password property is cleared immediately after every attempt, success or not.
  2. **Act:** show "Hi, Juan Dela Cruz" and the user's current state from `AttendanceService::openSessionFor`:
     - not clocked in → a dropdown of Ongoing projects ("CODE · Name"; the phone's own picker scrolls, so many projects are fine) and an amber **Clock In** button;
     - clocked in → the project, "Clocked In since 7:00 AM" with a running timer, and a red **Clock Out** button (no extra confirm step; the worker just verified with their password).
     - A "Not you? Start over" link returns to step 1 and clears everything.
  - The verified user is kept only as a `#[Locked]` user ID plus a verified-at time; the Clock In/Out action re-checks that the ID is set and was verified less than 2 minutes ago, otherwise it returns to step 1 with "Please enter your username and password again."
  - Clock In/Out calls `AttendanceService::clockIn` / `clockOut` with the browser location (reuse the `locate()` helper). Rule violations (`AttendanceException`) show in the callout.
  - **Right after a successful clock in/out**, reset every field and the verified user, return to step 1, and show a toast ("Juan Dela Cruz — Clocked In at 7:02 AM" / "Juan Dela Cruz — Clocked Out at 11:30 AM"). The worker confirms through the live list.
- Live attendance list on the right (below the form on phones): heading "Today's attendance", up to **10** rows from `KioskService::recentDuties(10)`, each with `<x-avatar>`, "Juan Dela Cruz", an `<x-status-badge>` "Clocked In" (green) or "Clocked Out" (zinc), the project name and the time (`g:i A`). Refreshes with `wire:poll.10s` and immediately after the kiosk's own clock in/out; the newest row is highlighted for a few seconds. Empty state: "No one has clocked in yet today." Never show rates, hours, costs or employee numbers.
- Phone and tablet layout: standard-size fields and full-width buttons 48 px tall (comfortable touch targets, not oversized); on tablet landscape and desktop the form is on the left and the live list on the right.
- Look and feel ("alive"): navy hero band with a blueprint grid and gold line like the login page, a large live clock with a time-of-day greeting, a Sign in → Clock step indicator, a pulsing live dot and an "N clocked in now" counter (`KioskService::onDutyCount()`), new rows sliding in; all motion respects reduced-motion.

**Acceptance criteria**

- [ ] `/kiosk` opens without logging in, on phone (375 px) and tablet widths.
- [ ] Wrong username or password shows "These credentials do not match our records." and no button.
- [ ] After 5 wrong passwords for the same username from the same device, the 6th attempt shows the 15-minute lockout message (the same lockout as the login page).
- [ ] A worker who is not clocked in sees Clock In and the Ongoing projects only; after clocking in, the fields clear and "Juan Dela Cruz · Clocked In · Riverside Townhomes · 7:02 AM" is the top row of the live list.
- [ ] The same worker entering their credentials again sees Clock Out; after clocking out, the fields clear and a "Clocked Out" row for them is on top.
- [ ] An inactive user gets the inactive message; a user with a temporary password (`must_change_password`) can still clock in.
- [ ] The live list shows at most 10 rows, only today's, newest first, with no money or employee numbers.
- [ ] Nobody is logged in to the web app by using the kiosk.

**Tests**

- Feature: guest `GET /kiosk` returns 200 and shows the Username and Password fields; a logged-in user can also open it.
- Feature (Livewire): correct credentials of a worker not clocked in → step 2 with Clock In and only Ongoing projects; the password property is empty after verifying.
- Feature: wrong password → `auth.failed` error, stays on step 1, no attendance created; unknown username → same message.
- Feature: 5 wrong passwords then a 6th attempt (even correct) → lockout message with minutes remaining; the login page is locked for that username too.
- Feature: inactive user → `auth.inactive` message; user without a role (no `attendance.clock`) → refused.
- Feature: `must_change_password` user → can clock in.
- Feature: clock in → open attendance with the chosen project and the user's rate; all fields and the verified user are reset; `auth()->check()` is false.
- Feature: verified user already clocked in → Clock Out shown; clocking out at 11:30 after 7:00 (`$this->travelTo()`) → closed attendance with 270 minutes, 4.50 hours, ₱360.00; fields reset.
- Feature: tampered request — calling `clockIn` without verifying, or with a verification older than 2 minutes (`$this->travel(3)->minutes()`) → back to step 1, nothing created; a non-Ongoing project ID → `ProjectNotOngoingException` message, nothing created.
- Feature: "Start over" clears the verified user and fields.
- Feature: `recentDuties(10)` with 12 clock events today and 2 yesterday → 10 rows, newest first, none from yesterday; an attendance record clocked in and out today gives both a "Clocked In" and a "Clocked Out" row; void attendances are left out.
- Unit: `displayName` — "Juan" + "Dela Cruz" → "Juan Dela Cruz"; "Maria" + "Santos" → "Maria Santos".
- Feature (data provider): admin, staff and worker can each clock in and out at the kiosk.

**Verify:** open http://wrj-hris.test/kiosk in a private window (not logged in), clock a worker in and out, and check the live list; try 6 wrong passwords; repeat at 375 px width.

#### Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-10.2 – Photo capture on clock in/out

**Goal:** every clock in and clock out, at `/kiosk` and on `/clock`, requires a photo of the worker taken with the device camera, stored privately with the attendance so Admin and Staff can check who actually clocked in.

**Depends on:** T-10.1, T-10

**Current implementation**

- `attendances` table (T-09) has no photo columns. `AttendanceService::clockIn(User, Project, ?lat, ?lng)` and `clockOut(User, ?lat, ?lng)` save the attendance inside a transaction with a user-row lock.
- `/clock` (`App\Livewire\Attendance\Clock`, T-10) and `/kiosk` (`App\Livewire\Attendance\Kiosk`, T-10.1) call those methods from an Alpine `clock(action)` helper that first gets the browser location, then calls the Livewire action.
- The `local` disk (`config/filesystems.php`) stores files under `storage/app/private`, which is not publicly reachable. It has `'serve' => true`, which only allows signed temporary URLs; do not generate `temporaryUrl()` links for photos, so the permission-checked route below stays the only way to view them.
- `attendance.view-all` is held by Admin and Staff (`RolesAndPermissionsSeeder`); there is no settings table yet (it arrives with T-14).
- PRD section 4 lists "Biometrics / face recognition" as out of scope: the photo is only stored as proof; nothing compares faces.

**Build**

- `config/attendance.php` with `'require_photo' => (bool) env('ATTENDANCE_REQUIRE_PHOTO', true)`. Read it through `App\Support\AttendancePhotos::required(): bool` so a later Settings screen can replace the source in one place.
- New migration (new file; do not edit the T-09 migration): add `clock_in_photo_path` and `clock_out_photo_path` (nullable string 255) to `attendances`, with a working `down()`.
- `App\Support\AttendancePhotos`:
  - `required(): bool`.
  - `store(UploadedFile $photo, User $user, string $type): string` — saves to the `local` disk at `attendance-photos/{Y}/{m}/{user_id}-{type}-{uuid}.jpg` and returns the path; `$type` is `in` or `out`.
  - `rules(): array` — `required` when `required()` is true, otherwise `nullable`; plus `image`, `mimes:jpeg,png`, `max:2048` (KB).
- `AttendanceService::clockIn` and `clockOut` get an optional `?string $photoPath = null` parameter, saved to `clock_in_photo_path` / `clock_out_photo_path`. Existing calls without a photo keep working.
- Camera step, shared by both screens as a Blade component `resources/views/components/camera-capture.blade.php` (Alpine):
  - Opens the front camera with `navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } })` in a live preview, with a large "Take photo" button, then shows the snapshot with "Retake" and "Use photo".
  - Draws the frame to a canvas, scales it to at most 720 px on the long side, encodes JPEG at quality 0.8, and uploads it with Livewire's file upload (`WithFileUploads`, `$wire.upload('photo', blob)`) before the clock action is sent.
  - Stops the camera stream after the photo is taken or the step is cancelled.
  - If the camera is denied or missing and a photo is required, show "Allow camera access to clock in or out. Ask your admin if this device has no camera." and keep the Clock In/Out button disabled.
- `/clock` and `/kiosk`: when `AttendancePhotos::required()` is true, the Clock In / Clock Out button opens the camera step first; the action validates the `photo` property with `AttendancePhotos::rules()`, stores it with `AttendancePhotos::store`, and passes the path to `AttendanceService`. After success the photo property is reset (the kiosk already resets everything). When not required, the flow is unchanged.
- Viewing: route `GET /attendance/{attendance}/photo/{type}` (name `attendance.photo`, middleware `auth` and `permission:attendance.view-all`, `type` constrained to `in|out`) streams the file from the `local` disk with `Content-Type: image/jpeg`; 404 when the path is empty or the file is missing. Photos are never served from `public/`. (T-11 will show thumbnails in the attendance history using this route.)

**Acceptance criteria**

- [ ] On `/clock` and `/kiosk`, Clock In and Clock Out cannot complete without a photo while `require_photo` is true.
- [ ] After clocking in with a photo, the attendance has `clock_in_photo_path` set and the file exists under `storage/app/private/attendance-photos/…`; clocking out sets `clock_out_photo_path`.
- [ ] Admin and Staff can open the photo at `/attendance/{id}/photo/in`; a worker gets 403; a guest is sent to the login page.
- [ ] With `ATTENDANCE_REQUIRE_PHOTO=false`, clock in/out works without the camera step, exactly as before.
- [ ] On a phone (375 px) the preview and buttons fit without horizontal scrolling.

**Tests**

- Feature (`Storage::fake('local')`, `UploadedFile::fake()->image('me.jpg', 720, 960)`): `/clock` clock in with a photo → open attendance, `clock_in_photo_path` set, file exists on the fake disk; clock out with a photo → `clock_out_photo_path` set.
- Feature: `/clock` clock in without a photo while required → validation error on `photo`, no attendance created.
- Feature: `/kiosk` (verified worker) clock in and clock out with a photo → both paths set; without a photo → error, nothing created.
- Feature: a non-image upload (`UploadedFile::fake()->create('a.pdf', 10)`) and an image over 2 MB → validation error.
- Feature: `config(['attendance.require_photo' => false])` → clock in and out without a photo work on both screens.
- Feature (data provider): `GET /attendance/{id}/photo/in` — admin 200 with `image/jpeg`, staff 200, worker 403, guest redirected to login; missing file or `type` other than `in|out` → 404.
- Feature: existing `AttendanceService` calls without a photo still work (T-09 tests stay green).
- Unit: `AttendancePhotos::rules()` is `required` when required and `nullable` when not.

**Verify:** on a phone or tablet, clock in at `/kiosk` and `/clock`, allow the camera, take the photo, then open `/attendance/{id}/photo/in` as Admin; deny the camera once and confirm the button stays disabled with the message.

#### Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-11.1 – Approved devices for kiosk and clock in/out

**Goal:** a device that is not approved sees an "Approval needed" screen instead of the kiosk at `/kiosk` or the Clock In/Out page at `/clock`, taps "Request access" to send a request, and can use the page only after an Admin approves it on a new Devices page.

**Depends on:** T-10, T-10.1, T-10.2

**Current implementation**

- `/kiosk` (`App\Livewire\Attendance\Kiosk`, T-10.1, layout `layouts::kiosk`) has no login; its actions are `verify()`, `clockIn()` and `clockOut()`, and the view embeds `<livewire:attendance.kiosk-duties />`.
- `/clock` (`App\Livewire\Attendance\Clock`, T-10) checks `attendance.clock` in `boot()`; its actions are `clockIn()` and `clockOut()`; errors use `addError('clock', …)` and the `clock-error` callout.
- Photos are switched on and off with `config('attendance.require_photo')` (`config/attendance.php`, `ATTENDANCE_REQUIRE_PHOTO`, false in `phpunit.xml`) read through `App\Support\AttendancePhotos::required()`.
- Menu items, their routes and permission middleware come from `App\Support\Navigation::items()`; permissions are seeded by `RolesAndPermissionsSeeder::ROLE_PERMISSIONS`; `tests/Feature/RolesAndPermissionsTest.php`, `NavigationTest` and `RouteAuthorizationTest` list every permission and menu route.
- `spatie/laravel-activitylog` v5 is installed (`activity_log` table migrated) but not yet written to.
- A web page cannot read a phone's or tablet's hardware ID, and native apps are out of scope (PRD 4), so a device is a browser on that device, remembered with a long-lived cookie. A different browser, a private window or cleared browser data is a new device that must request access again.

**Build**

- Config: `config/attendance.php` gets `'require_approved_device' => (bool) env('ATTENDANCE_REQUIRE_APPROVED_DEVICE', true)`; `phpunit.xml` sets `ATTENDANCE_REQUIRE_APPROVED_DEVICE=false` so existing kiosk and clock tests keep passing. Read it through `DeviceService::required()`.
- Migration (new file) `create_devices_table`: `id`, `token_hash` (string 64, unique: SHA-256 of the cookie token, never the token itself), `code` (string 7, unique, e.g. `K7F-29Q`, uppercase letters and digits without 0/O/1/I), `name` (string 100, nullable), `status` (string 20: `pending` / `approved` / `blocked`, default `pending`), `requested_from` (string 10: `kiosk` or `clock`), `requested_by` (nullable FK users: the signed-in user who asked from `/clock`; null from the kiosk), `requested_at`, `last_seen_at` (datetime), `browser` (string 100), `platform` (string 100), `user_agent` (text), `ip_address` (string 45), `last_user_id` (nullable FK users), `approved_by` (nullable FK users), `approved_at` (nullable datetime), timestamps, soft deletes; index on `status`.
- Model `App\Models\Device` (`SoftDeletes`; constants `STATUS_PENDING`, `STATUS_APPROVED`, `STATUS_BLOCKED`; `STATUSES` with label and badge color: Approved green, Pending amber, Blocked red; `statusLabel()` / `statusColor()` like `Attendance`), factory with `approved()`, `pending()` and `blocked()` states.
- `App\Support\UserAgent::describe(string $userAgent): array{browser: string, platform: string}` — simple, dependency-free parsing ("Edge", "Chrome", "Firefox", "Safari"; "iPad", "iPhone", "Android", "Windows", "macOS"; otherwise "Unknown"). No new Composer package.
- `App\Services\DeviceService`:
  - `find(Request $request): ?Device` — reads the `wrj_device` cookie (Laravel-encrypted, `HttpOnly`, `SameSite=Lax`, 5 years) and returns its device, or null when there is no cookie, the token is unknown, or the device is archived. **Creates nothing.** For a found device it updates `last_seen_at` and `ip_address` at most once every 5 minutes and re-queues the cookie so its 5-year expiry renews on each visit.
  - `state(Request $request): string` — `allowed` (an approved device, or `required()` is false), `new` (no device yet), `pending` or `blocked`.
  - `requestAccess(Request $request, string $from, ?User $requestedBy): Device` — when the browser already has a pending device, returns it (no duplicate); otherwise creates a random 40-character token, stores a new `pending` device with a unique `code`, `requested_from`, `requested_by`, `requested_at`, the browser, platform, user agent and IP, and queues the cookie. At most 5 requests per IP address per hour (`RateLimiter`); over the limit it throws a `ValidationException` "Too many requests from this network. Try again later."
  - `approve(Device $device, string $name, User $admin)`, `block(Device $device, User $admin)`, `rename(Device $device, string $name, User $admin)`, `archive(Device $device, User $admin)` — each writes `activity('devices')->performedOn($device)->causedBy($admin)` with the old and new status (and name).
  - `recordUser(Device $device, User $user)` — sets `last_user_id` after a successful clock in or clock out.
  - `prunePending(): int` — archives `pending` devices not seen for 30 days.
- Approval screen, one Blade component `resources/views/components/device-approval.blade.php` used by both pages (props: `state`, `code`, `requestedAt`), in a centered white card (`rounded-card shadow-card`) with a large icon:
  - **New device** (`state = new`): shield icon, heading "This device needs approval", text "To keep attendance accurate, only devices approved by your admin can use this page. Tap Request access to send a request.", a primary `btn-accent` button **Request access** (`wire:click="requestAccess"`, `data-test="request-access-button"`, shows "Sending…" while loading), and a muted line "Your admin will see this device's browser and type, not your personal data."
  - **Pending** (`state = pending`): clock icon, heading "Request sent", text "Your admin needs to approve this device. Show them this code:", the device code in large monospace letters (`data-test="device-code"`), "Requested :time" (e.g. "Requested Oct 24, 9:05 AM"), and a secondary **Check again** button (`wire:click="$refresh"`, `data-test="check-again-button"`).
  - **Blocked** (`state = blocked`): no-symbol icon in red, heading "This device is blocked", text "Ask your admin if you think this is a mistake.", the device code, and no request button.
- Kiosk (`/kiosk`):
  - When `state` is not `allowed`, `render()` shows only the approval screen inside the kiosk layout (hero band and floating card); the sign-in form, step bar and `<livewire:attendance.kiosk-duties />` are not rendered.
  - New action `requestAccess(DeviceService $devices)` → `requestAccess($request, 'kiosk', null)`, then shows the Pending screen.
  - `verify()`, `clockIn()` and `clockOut()` return 403 when the state is not `allowed`, so a tampered request cannot skip the screen. After a successful clock in or out, `recordUser()`.
- Clock In/Out (`/clock`):
  - The page header stays; when `state` is not `allowed`, the approval screen replaces the Clock In/Out card and the Today panel (no project picker, buttons or camera modals are rendered).
  - New action `requestAccess(DeviceService $devices)` → `requestAccess($request, 'clock', Auth::user())`.
  - `clockIn()` and `clockOut()` re-check the state on the server and, when not `allowed`, add the `clock` error "This device is not approved for clock in/out." and save nothing. After a successful clock in or out, `recordUser()`.
- New permission `devices.manage` for `admin` only, added to `RolesAndPermissionsSeeder::ROLE_PERMISSIONS` (and to `PermissionCatalog` under Admin as "Manage devices" if T-20 is already built); update the tests that list every permission and menu route.
- Devices page `App\Livewire\Devices\Index` (`#[Title('Devices')]`, view `resources/views/livewire/devices/index.blade.php`), menu item in `Navigation::items()`: `['label' => 'Devices', 'url' => 'devices', 'route' => 'devices.index', 'group' => 'Admin', 'icon' => 'device-tablet', 'permissions' => ['devices.manage'], 'component' => Devices\Index::class]`; `boot()` and every action check `devices.manage`.
  - `<x-page-header>` "Devices", "Phones, tablets and computers allowed to use the kiosk and Clock In/Out."
  - Stat cards: Pending requests, Approved, Blocked.
  - Filter toolbar: search by name or code, status select, `<x-filter-chip>`s and "Clear filters".
  - Table in `<x-data-card>`, paginated with rows per page (`WithPerPage`, `<x-table-footer>`): Device (name or "Unnamed device", the code in a mono pill, and a "This device" badge on the Admin's own browser via `find()`), Requested (from Kiosk / Clock In/Out, by whom when known, and when), Browser / OS, Last seen (relative, exact time in the tooltip), Last user (`<x-avatar>` + name), Status (`<x-status-badge>`), and a `flux:dropdown` with Approve (opens a modal asking for a name, e.g. "Site A tablet"), Rename, Block, Archive. Pending requests first, then newest `last_seen_at`. `<x-empty-state>` when empty; stacked cards on phones.
- Pruning: a daily scheduled command `devices:prune-pending` in `routes/console.php` calls `prunePending()`.

**Acceptance criteria**

- [ ] Opening `/kiosk` on a new browser shows "This device needs approval" with a Request access button, and the sign-in form is not shown; no device is saved until the button is tapped.
- [ ] Tapping Request access saves one pending device and shows "Request sent" with its code; tapping again or reloading shows the same code and saves no second device.
- [ ] Opening `/clock` on a new browser shows the same screen in place of the Clock In/Out card; the request records the signed-in user as `requested_by`.
- [ ] After the Admin approves the code on Devices, "Check again" (or a reload) shows the normal kiosk or Clock In/Out page, and clock in/out works.
- [ ] A blocked device shows "This device is blocked" with no Request access button; an archived device shows the Request access screen again.
- [ ] Direct `verify`, `clockIn` or `clockOut` calls from a device that is not approved save nothing.
- [ ] Only Admin sees Devices in the menu; Staff and Worker get 403 on `/devices`.
- [ ] With `ATTENDANCE_REQUIRE_APPROVED_DEVICE=false`, both pages work as before and show no approval screen.

**Tests**

- Unit: `UserAgent::describe()` — an Android Chrome, an iPhone Safari, a Windows Edge and an unknown string give the expected browser and platform.
- Unit: generated device codes match `^[A-HJ-NP-Z2-9]{3}-[A-HJ-NP-Z2-9]{3}$` (no 0, O, 1 or I).
- Feature (`config(['attendance.require_approved_device' => true])`): `GET /kiosk` with no cookie shows "This device needs approval" and `data-test="request-access-button"`, does not show the sign-in form, and creates no device.
- Feature: kiosk `requestAccess()` creates one pending device with `requested_from = kiosk`, queues the `wrj_device` cookie and shows the code and "Request sent"; calling it again with the same cookie creates no second device.
- Feature: `/clock` `requestAccess()` as a worker creates a pending device with `requested_from = clock` and `requested_by` = the worker.
- Feature: the 6th `requestAccess()` from one IP within an hour shows the "Too many requests" error and creates nothing.
- Feature: with an approved device cookie, the kiosk shows the sign-in form and `/clock` shows the Clock In button; a clock in sets `last_user_id`.
- Feature: with a pending device, kiosk `verify()` returns 403 and `/clock` `clockIn()` adds the `clock` error and creates no attendance.
- Feature: a blocked device shows "This device is blocked" and no request button; an archived device shows the Request access screen.
- Feature: approve, rename, block and archive change the device and each writes an `activity_log` row with the Admin as causer.
- Feature (data provider): `/devices` — admin 200, staff 403, worker 403; guest redirected to login.
- Feature: `devices:prune-pending` archives a pending device last seen 31 days ago and keeps one seen 29 days ago and every approved device.

**Verify:** set `ATTENDANCE_REQUIRE_APPROVED_DEVICE=true`; open `/kiosk` on a tablet, tap Request access and note the code; on a computer, log in as Admin → Admin → Devices, approve the code as "Site A tablet"; tap Check again on the tablet and clock in; open `/clock` on a phone, request access, approve it, and clock in; block the phone and confirm it shows "This device is blocked".

#### Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-11.2 – User shift schedule

**Goal:** an Admin sets each user's shift type (One shift a day, Two shifts a day or Flexible), their Monday-to-Sunday In / Out times and which days are rest days (days off) on the user's edit page, so later attendance can be counted against the shift.

**Depends on:** T-06

**Current implementation**

- The user edit page `/users/{user}/edit` (`App\Livewire\Users\Edit`, view `resources/views/livewire/users/edit.blade.php`, permission `users.manage`, behind `password.confirm`) has sections "Details", "Rate history" and "Account actions" as white cards (`rounded-card bg-white p-6 shadow-card`).
- `App\Models\User` uses `SoftDeletes` and `HasRoles`; `UserService` and `UserRateService` hold the user business logic; the hourly rate is saved on each attendance at clock-in so later changes never alter past costs (PRD 7.4 rule 4). The shift follows the same rule in T-11.3.
- There is no shift data yet. Without a shift, attendance is counted exactly as clocked (PRD 7.1).

**Build**

- Migration (new file) `add_shift_type_to_users_table`: `shift_type` string(20) not null, default `flexible`. Constants on `User`: `SHIFT_ONE = 'one'`, `SHIFT_TWO = 'two'`, `SHIFT_FLEXIBLE = 'flexible'`, and `SHIFT_TYPES` with labels "One shift a day", "Two shifts a day (morning and afternoon)", "Flexible (no fixed schedule)". `shift_type` is not mass assignable.
- Migration (new file) `create_user_shifts_table`: `id`, `user_id` (FK users), `weekday` (unsigned tinyint 1–7, ISO: 1 = Monday … 7 = Sunday), `is_rest_day` (boolean, default false), `first_in`, `first_out`, `second_in`, `second_out` (`time`, nullable), timestamps; unique (`user_id`, `weekday`). Model `App\Models\UserShift`; `User::shifts()` has-many, ordered by `weekday`.
  - One shift a day uses `first_in` / `first_out` ("In" / "Out"); the second pair stays null.
  - Two shifts a day uses `first_in` / `first_out` ("Morning In" / "Morning Out") and `second_in` / `second_out` ("Afternoon In" / "Afternoon Out").
  - Flexible keeps no rows.
- `App\Services\UserShiftService`:
  - `schedule(User $user): array` — the 7 days (Monday first) with rest day flag and times as `H:i`.
  - `update(User $user, string $type, array $days, User $admin): void` — validates and saves inside a transaction; switching to Flexible deletes the user's rows; switching from Two to One clears `second_in` / `second_out`; writes one `activity('shifts')->performedOn($user)->causedBy($admin)` with the old and new type and days.
  - `windowsFor(User $user, CarbonInterface $workDate): ?array` — the shift windows of that date in `Asia/Manila` as a list of `[start, end]` datetimes; `null` for Flexible; `[]` for a rest day. A One-shift window whose Out is earlier than its In ends the next day (night shift, e.g. 22:00 → 06:00). Used by T-11.3.
- Validation (server side, messages in simple English):
  - `type` in `SHIFT_TYPES`.
  - Every day that is not a rest day needs all times of its type, in 24-hour `H:i` (the inputs are `type="time"`).
  - One shift: In and Out must differ (Out earlier than In means it ends the next day).
  - Two shifts: Morning In < Morning Out ≤ Afternoon In < Afternoon Out, all on the same day.
  - At least one working day unless the type is Flexible.
- Livewire component `App\Livewire\Users\ShiftSchedule` (view `resources/views/livewire/users/shift-schedule.blade.php`), embedded on the edit page as a new "Shift" card between "Details" and "Rate history" with `<livewire:users.shift-schedule :user="$user" />`; `boot()` and `save()` check `users.manage`.
  - A "Shift type" `flux:select` with the three options; the table below updates as soon as the type changes.
  - Flexible: a note "Hours count exactly as clocked in and out." and no table.
  - One or Two shifts: a `flux:table` with a row per day (Monday … Sunday) and columns Day, then In / Out, or Morning In / Morning Out / Afternoon In / Afternoon Out (`flux:input type="time"`), and a last column **Rest day**. A small "Copy Monday to all working days" link fills the other working days (rest days are left alone). This table is a fixed 7-row form, so it is not paginated.
  - Rest day (day off), per day:
    - A `flux:checkbox` labeled "Rest day" in the row's last column (`wire:model.live="days.{weekday}.is_rest_day"`, `data-test="rest-day-{weekday}"`).
    - Ticking it makes the row a rest day at once: the time inputs are replaced by a muted `<x-status-badge color="zinc">Rest day</x-status-badge>` spanning the time columns, and the row gets a soft gray background (`bg-neutral-soft/60`). Unticking brings the inputs back, keeping any times typed before (they are only cleared when saved as a rest day).
    - When a user first switches from Flexible to One or Two shifts, the table starts with Monday to Saturday as working days (08:00–17:00, or 08:00–12:00 and 13:00–17:00) and **Sunday ticked as Rest day**; the Admin can change any day.
    - Saving a rest day stores `is_rest_day = true` and sets its four times to null; a rest day needs no times and is never validated for them.
    - Under the table, a one-line summary: "Working days: Mon–Sat · Rest day: Sun" (or "Rest days: Sat, Sun"), updated as boxes are ticked.
  - Phones: one card per day with the day name and the "Rest day" checkbox on the top line, and the time inputs stacked below (hidden on a rest day, replaced by the "Rest day" badge).
  - "Save shift" button (`btn-accent`), errors under each input, toast "Shift saved. It applies to attendance clocked in from now on."
- Add user also has the Shift card (same editor, shared through `App\Livewire\Users\Concerns\EditsShift` and the `livewire.users.partials.shift-fields` partial), starting on Two shifts a day with the default week. Save user checks the shift together with the other fields (all errors at once) and `UserService::create($data, $type, $days)` saves the user and the shift in one transaction through `UserShiftService::startWith()`. While the times are untouched, changing the type loads that type's defaults. The `users.shift_type` column default stays `flexible`, so existing users and users made elsewhere (the admin seeder, test factories) are not changed.
- The users list (`/users`) gets no new column in this ticket.
- `UserFactory` gets states `oneShift(string $in = '08:00', string $out = '17:00')`, `twoShifts(string $morningIn = '08:00', string $morningOut = '12:00', string $afternoonIn = '13:00', string $afternoonOut = '17:00')` with Monday–Saturday working and Sunday as rest day, and the default stays Flexible.

**Acceptance criteria**

- [ ] On a user's edit page, the Admin picks "Two shifts a day", sets Monday to Saturday to 8:00 AM–12:00 PM and 1:00 PM–5:00 PM, Sunday as rest day, saves, and the same values show after reload.
- [ ] Ticking "Rest day" on Sunday hides Sunday's time inputs and shows a gray "Rest day" badge; after saving, Sunday has `is_rest_day = true` and no times, and the summary reads "Working days: Mon–Sat · Rest day: Sun".
- [ ] Any day can be a rest day (for example Saturday and Sunday), and unticking it brings its time inputs back.
- [ ] Switching the type to "One shift a day" shows only In / Out columns; to "Flexible" hides the table.
- [ ] Morning Out after Afternoon In, or a working day with an empty time, shows an error and saves nothing.
- [ ] On Users → Add user, the Admin sets the shift type, times and rest days before saving (it starts on Two shifts a day: Monday to Saturday 08:00–12:00 and 13:00–17:00, Sunday as rest day); the new user is saved with that shift. An invalid shift shows its errors with the other fields and creates no user. Existing users stay Flexible until a shift is set.
- [ ] Staff and Worker cannot open the page or call `save()`.

**Tests**

- Unit: `windowsFor()` — two shifts on a Monday 2026-10-19 give `[2026-10-19 08:00, 12:00]` and `[13:00, 17:00]`; the Sunday rest day gives `[]`; Flexible gives `null`; a One shift 22:00–06:00 on Monday gives `[2026-10-19 22:00, 2026-10-20 06:00]`.
- Feature: saving two shifts writes 7 rows with the right times and rest day; a second save updates the rows (still 7, no duplicates).
- Feature: ticking `days.7.is_rest_day` (Sunday) and `days.6.is_rest_day` (Saturday) with times still filled in saves both with `is_rest_day = true` and null times, and passes validation even though their times were not checked.
- Feature: switching a Flexible user to "Two shifts a day" shows Monday to Saturday filled with the default times and Sunday ticked as Rest day (`data-test="rest-day-7"` checked).
- Feature: "Copy Monday to all working days" fills Tuesday to Saturday and leaves the Sunday rest day without times.
- Feature: switching from Two to One clears the afternoon times; switching to Flexible deletes the rows and sets `shift_type = flexible`.
- Feature (data provider): invalid input — Morning In 12:00 / Morning Out 08:00; Morning Out 13:30 with Afternoon In 13:00; empty Afternoon Out on a working day; all 7 days as rest day with type One — each gives a validation error and changes nothing.
- Feature: saving writes one `activity_log` row with the Admin as causer and the old and new schedule.
- Feature (data provider): the Shift card on `/users/{user}/edit` — admin sees it (after password confirmation); staff and worker get 403; `ShiftSchedule::save()` as staff returns 403.

**Verify:** log in as Admin → Users → edit a worker → Shift: choose "Two shifts a day", fill Monday, use "Copy Monday to all working days", tick "Rest day" on Saturday and Sunday and check the summary line, save and reload; try an invalid time and see the error; check a phone width of 375 px.

#### Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-11.3 – Count worked time within the shift

**Goal:** when a user with a shift clocks out, only the minutes inside that day's shift windows count as worked time and labor cost (clock in 7:50 AM and out 12:24 PM on an 8:00–12:00 shift counts 8:00–12:00 = 4.00 h), while the real clock-in and clock-out times stay saved.

**Depends on:** T-11.2, T-09, T-10

**Current implementation**

- `AttendanceService::clockOut()` sets `minutes_worked` to all minutes from `clock_in_at` to `clock_out_at`, then `hours_worked` and `labor_cost` from `LaborCost::forMinutes($minutes, $session->hourly_rate)` (whole centavos, half-up). `clockIn()` saves `hourly_rate` on the attendance so later rate changes never alter past costs (PRD 7.4 rule 4).
- `attendances` has `clock_in_at`, `clock_out_at`, `minutes_worked`, `hours_worked`, `labor_cost` (T-09 migration); the history pages (T-11) show the real In / Out times and "Worked time" from `hours_worked`; totals add up `hours_worked` and `labor_cost`.
- T-11.2 adds `users.shift_type` and `user_shifts`, and `UserShiftService::windowsFor(User, workDate)` returning the shift windows of a date (`null` for Flexible, `[]` for a rest day).
- **This changes PRD 7.1.** Today hours = clock out − clock in. After this ticket, for users with a shift, hours = the minutes of the attendance inside the shift windows. Users on a Flexible shift (everyone until T-11.2 is used) keep the PRD 7.1 rule, so the PRD 10.2 cases stay valid for them. PRD 7.1 and 10.2 must be updated with this ticket.

**Build**

- Migration (new file) `add_shift_columns_to_attendances_table`: `shift_windows` (json, nullable: the windows saved at clock-in, `null` = Flexible) and `clocked_minutes` (unsigned int, nullable: all minutes from clock in to clock out, kept for reference). `minutes_worked` becomes the counted minutes.
- `App\Support\Costing\ShiftMinutes::counted(CarbonInterface $in, CarbonInterface $out, ?array $windows): int` (pure, no database):
  - `null` windows (Flexible) → all minutes from `$in` to `$out` (unchanged behavior).
  - Otherwise the sum of the overlaps between [`$in`, `$out`] and each window, in whole minutes; the gap between two windows (lunch) is not counted; a rest day (`[]`) or an attendance fully outside the windows counts 0.
  - Never negative; never more than the clocked minutes.
- `AttendanceService::clockIn()`: save `shift_windows` from `UserShiftService::windowsFor($user, work date)` as `[['start' => 'Y-m-d H:i', 'end' => 'Y-m-d H:i'], …]`, the same way the hourly rate is saved, so a later shift change never alters this attendance.
- A night shift belongs to the day it starts: at clock-in, the part of the previous day's shift that runs past midnight is saved too, so a worker on 22:00–06:00 who clocks in at 00:10 counts 00:10–06:00 (350 minutes, 5.83 h, ₱466.67 at ₱80.00/hr).
- `AttendanceService::clockOut()`: `clocked_minutes` = all minutes; `minutes_worked` = `ShiftMinutes::counted()` using the saved `shift_windows`; `hours_worked` and `labor_cost` from `LaborCost::forMinutes(minutes_worked, hourly_rate)`. Open attendance clocked in before this ticket (no `shift_windows`) is treated as Flexible.
- `Attendance` model: cast `shift_windows` to array; `isOutsideShift(): bool` (clocked minutes > 0 and counted minutes = 0); `uncountedMinutes(): int` (`clocked_minutes − minutes_worked`).
- Display, keeping the real times:
  - All Attendance and My Attendance (T-11): In / Out show the real times; Worked time shows the counted hours ("4.00 h"). When minutes were cut, a small muted line under it reads "Clocked 4h 34m" with a tooltip "Only time inside the shift (8:00 AM–12:00 PM) counts." When nothing counted, a red `<x-status-badge>` "Outside shift" appears under the hours in the Worked time cell (the Status column holds the day's Present / Absent badge since T-11.4).
  - The Clock In/Out page shows, under the project picker when the user has a shift today, "Your shift today: 8:00 AM–12:00 PM, 1:00 PM–5:00 PM" (or "Rest day"), and the running Worked time still shows real elapsed time while Clocked In.
- Totals (T-11 Total rows, `AttendanceService::today()`, project running expenses in T-16) keep adding `hours_worked` and `labor_cost`, so they automatically use counted time.
- T-12 corrections (built after this ticket) recompute with `ShiftMinutes::counted()` and the attendance's saved `shift_windows`; T-12 lists this.

**Acceptance criteria**

- [ ] A user with an 8:00–12:00 shift who clocks in at 7:50 AM and out at 12:24 PM at ₱80.00/hr gets 4.00 h and ₱320.00; the In / Out columns still show 7:50 AM and 12:24 PM.
- [ ] A Flexible user clocking 7:00–11:30 still gets 4.50 h and ₱360.00 (PRD 10.2).
- [ ] Changing a user's shift after they clocked in does not change that attendance's counted hours.
- [ ] An attendance on a rest day counts 0.00 h and ₱0.00 and shows "Outside shift".
- [ ] The project's running expenses and the All Attendance totals use the counted amounts.

**Tests**

- Unit (`ShiftMinutes::counted()` then `LaborCost::forMinutes()`, rate ₱80.00/hr unless stated):

| Case | Shift windows | Clock in – out | Counted minutes | Hours | Labor cost (₱) |
| --- | --- | --- | --- | --- | --- |
| Early in, late out | 08:00–12:00 | 07:50–12:24 | 240 | 4.00 | 320.00 |
| Late in | 08:00–12:00 | 08:15–12:00 | 225 | 3.75 | 300.00 |
| Early out, uneven | 08:00–12:00 | 07:30–11:20 | 200 | 3.33 | 266.67 |
| Whole day, two shifts, no lunch clock-out | 08:00–12:00, 13:00–17:00 | 07:55–17:10 | 480 | 8.00 | 640.00 |
| Afternoon only | 08:00–12:00, 13:00–17:00 | 12:30–17:00 | 240 | 4.00 | 320.00 |
| Fully outside | 08:00–12:00 | 18:00–20:00 | 0 | 0.00 | 0.00 |
| Rest day | none (`[]`) | 08:00–12:00 | 0 | 0.00 | 0.00 |
| Flexible (PRD 10.2) | `null` | 07:00–11:30 | 270 | 4.50 | 360.00 |
| Night shift at ₱95.50/hr | 22:00–06:00 (next day) | 21:45–06:20 | 480 | 8.00 | 764.00 |

- Feature: clock in at 7:50 with a two-shift user, clock out at 12:24 → `clocked_minutes` 274, `minutes_worked` 240, `hours_worked` 4.00, `labor_cost` 320.00, `shift_windows` saved.
- Feature: change the user's shift between clock in and clock out → the counted minutes use the shift saved at clock-in.
- Feature: a Flexible user's clock in/out gives the same results as before this ticket (existing `AttendanceServiceTest` stays green).
- Feature: All Attendance shows "4.00 h", "Clocked 4h 34m" and the real times 7:50 AM / 12:24 PM; a rest-day attendance shows "Outside shift"; neither page shows the word "session".
- Feature: the Clock In/Out page shows "Your shift today" for a user with a shift and nothing for a Flexible user.

**Verify:** give a worker a Two shifts a day schedule (T-11.2); clock in early and out late (use `travelTo` in tinker or real time); open All Attendance and check the counted hours, the "Clocked …" line and the labor cost; check a Flexible user still counts every minute.

#### Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-11.4 – Daily attendance and By employee tabs

**Goal:** on All Attendance, Admin and Staff see in a "Daily attendance" tab every employee for one date as Present or Absent, and in a "By employee" tab one chosen employee's attendance day by day over a date range.

**Depends on:** T-11, T-11.1

**Current implementation**

- `/attendance` (route `attendance.index`, permission `attendance.view-all`, menu item in `App\Support\Navigation::items()`) is `App\Livewire\Attendance\Index` with view `resources/views/livewire/attendance/index.blade.php`:
  - `#[Url]` filters `from`, `to` (default this week through `AttendanceHistoryService::range()` / `currentWeek()`), `user`, `project`, `status`; `clearDates()` and `clearFilters()`.
  - Stat cards: Attendance records, Total hours, Labor cost, Clocked In now.
  - One table of attendance records (Date, Name, Project, In, Out, Worked time, Rate, Labor cost, Photos, Status) with a Total row (labor cost) and phone cards, paginated with `WithPerPage` and `<x-table-footer>`.
- Reused pieces: `AttendanceHistoryService::all()`, `totals()`, `clockedInNow()`; partials `livewire.attendance.partials.clock-out-time` (In/Out with `+1` superscript), `worked-time` (running time while Clocked In, otherwise `4.50 h`), `photo-thumbs` (thumbnails and the `attendance-photo` modal), `<x-avatar>`, `<x-status-badge>`, `App\Support\Money::format()`.
- The Status column shows the attendance status (`Attendance::STATUSES`: Clocked In, Clocked Out, Adjusted, Flagged, Void). This ticket replaces it with **Present / Absent** on both tabs.
- There are no attendance rows for days someone did not work, so "Absent" has to be built from the list of employees, not from `attendances`.
- `User` has `first_name`, `last_name`, `name`, `employee_no`, `status` (`active` / `inactive`), `SoftDeletes` and roles; every role has `attendance.clock`.
- Flux free has no tabs component; the tabs are a small custom tab bar built with brand tokens.

**Build**

- Presence rule (in `App\Models\Attendance`): `PRESENT_STATUSES = [open, closed, adjusted, flagged]` (everything except `void`). An employee is **Present** on a date when they have at least one attendance with that `work_date` in `PRESENT_STATUSES`; otherwise **Absent** (an employee whose only attendance that day is void is Absent). Void attendance is not listed in either tab.
- Days after today (in `Asia/Manila`) are neither Present nor Absent yet: their Status shows a dash (`data-test="presence-none"`) like other empty cells, and they are not counted as Absent (Daily attendance Absent card is 0 for a future date; Absent days count only up to today on By employee and My Attendance).
- Presence badge partial `resources/views/livewire/attendance/partials/presence-badge.blade.php`: Present `<x-status-badge color="green">`, Absent `<x-status-badge color="zinc">` (the same gray as Clocked Out), `data-test="presence-present"` / `presence-absent`.
- `AttendanceHistoryService` (new methods; the old single-table `all()`, `totals()`, `filtered()` and `clockedInNow()` are removed because nothing uses them any more):
  - `employees(): Builder<User>` — everyone who can clock in (`User::permission('attendance.clock')`), active and not archived, ordered by `last_name`, then `first_name`.
  - `daily(string $date, ?int $userId, int $perPage): LengthAwarePaginator` — one item per employee, ordered by last name (paginated by employee): `['user' => User, 'present' => bool, 'attendances' => EloquentCollection<Attendance>]` with that date's non-void attendance (project loaded, ordered by `clock_in_at`). Employees who are inactive or archived but have attendance on that date are included too, so no record is hidden. `$userId` narrows it to one employee.
  - `dailySummary(string $date, ?int $userId): array{employees: int, present: int, absent: int, labor_cost: string}` — counts with SQL, labor cost as the sum of `labor_cost` of counted attendance (closed, adjusted) as in `totals()`.
  - `employeeDays(int $userId, string $from, string $to, int $perPage): LengthAwarePaginator` — **one item per date** in the range, newest first, paginated by day: `['date' => Carbon, 'present' => bool, 'attendances' => EloquentCollection<Attendance>]`; dates without attendance are Absent. The range is capped at 92 days (a longer range is shortened to 92 days ending at `to`, with a note under the filters).
  - `employeeSummary(int $userId, string $from, string $to): array{present_days: int, absent_days: int, hours: string, labor_cost: string}` — hours and labor cost summed from counted attendance in SQL.
- `App\Livewire\Attendance\Index` becomes a page with two tabs, kept in the URL as `?tab=daily` (default) or `?tab=employee`:
  - New properties: `#[Url(as: 'tab')] public string $tab = 'daily'` (only `daily` / `employee` accepted, anything else falls back to `daily`), `#[Url] public string $date = ''` (default today in `Asia/Manila`; an invalid date falls back to today), `#[Url(as: 'employee')] public string $employee = ''` for the By employee tab. `from`, `to` and `user` stay. The `project` and `status` filters and their chips are removed.
  - `boot()` keeps checking `attendance.view-all`; switching tabs resets the page number; `clearFilters()` resets the current tab's filters to their defaults.
- Tab bar under the page header: two tabs with icons, "Daily attendance" (`calendar-days`) and "By employee" (`user`), `role="tablist"`, the active tab with a `brand-gold` underline and `aria-selected="true"`, `data-test="tab-daily"` / `tab-employee`; on phones the two tabs share the width.
- **Daily attendance** tab:
  - Filters: Date (`flux:input type="date"`, default today) and Employee (`flux:select`, first option "All employees", default All; the list shows "Last, First (EMP-0042)" ordered by last name), `<x-filter-chip>`s and "Clear filters" when not on today / All.
  - Stat cards: Employees, Present (green), Absent (gray), Labor cost for that date.
  - Table: Name (`<x-avatar>` + "Last, First"), Project, In, Out, Worked time, Rate, Labor cost, Photos, Status (Present / Absent). An employee with several attendance records that day (e.g. morning and afternoon) gets one row per record, with the name and Status on the first row only; an Absent employee gets a single row with dashes and the gray "Absent" badge. Ordered by last name ascending. Total row: labor cost for the date. Phones: one card per employee with the presence badge and their attendance under it.
  - Project filter ("All projects" or one Ongoing project, `?project=`): lists only the employees who worked on that project that day, each with only that project's attendance; the stat cards and Total use the same filter.
  - Sort by (`?sort=`, default Name): Name (last name A–Z), Project (project of their first attendance that day, A–Z) or Worked time (most hours that day first). Absent employees come after the present ones, by name. Sorting uses subqueries, so each employee stays one row; an unknown value falls back to Name; Clear filters resets the project and the sort.
  - Empty state when the employee filter matches nobody: "No employees to show."
- **By employee** tab:
  - Filters: Employee (`flux:select` with the placeholder "Select employee", default none) and From / To dates (default this week, same as today's page).
  - With no employee selected: the table is not shown; an `<x-empty-state>` reads "Select an employee to see their attendance." (`data-test="choose-employee"`).
  - With an employee: stat cards Present days, Absent days, Total hours, Labor cost; table Date, Project, In, Out, Worked time, Rate, Labor cost, Photos, Status — one row per attendance on days with attendance (date and Status on the first row of the day), one gray "Absent" row with dashes on days without; newest date first; Total row with hours and labor cost for the range. Phones: one card per day.
- **My Attendance** (`/attendance/mine`, `App\Livewire\Attendance\Mine`) shows the same Present / Absent days for the signed-in user through `employeeDays()` and `employeeSummary()`: every day of the range newest first, Absent rows with dashes, stat cards Present days, Absent days and Total hours, the Total row with hours, the 92-day note; still no peso amounts and no photos. The old `ownDays()` / `ownTotals()` are removed.
- Both tables keep the existing partials (`clock-out-time`, `worked-time` with the running time while Clocked In, `photo-thumbs`), `WithPerPage` with `<x-table-footer>`, stacked cards on phones, and never show the word "session".
- Update `tests/Feature/Attendance/AllAttendanceTest.php` where it expects the old single table, the `project` / `status` filters or the Clocked In / Clocked Out badges on this page; other pages keep those badges.

**Acceptance criteria**

- [ ] Opening All Attendance shows the "Daily attendance" tab for today with every active employee, ordered by last name, each marked Present (green) or Absent (gray).
- [ ] An employee who clocked in at 7:00 AM and out at 11:30 AM today shows that row (project, 7:00 AM, 11:30 AM, 4.50 h, rate, ₱ 360.00) with Present; an employee with no attendance today shows one row with dashes and Absent; an employee whose only attendance is void shows Absent.
- [ ] Picking another date shows that date's presence; picking one employee shows only them.
- [ ] The "By employee" tab shows "Select an employee to see their attendance." until an employee is chosen; after choosing one with attendance on Monday and Wednesday of this week, the table lists every day of the range with Monday and Wednesday Present and the other days Absent.
- [ ] Present days, Absent days, hours and labor cost on the By employee tab match the rows.
- [ ] The tab, date and employee stay in the URL, so a reload or a shared link opens the same view.
- [ ] Staff see both tabs; Workers still get 403 on `/attendance`.

**Tests**

- Feature (`travelTo('2026-10-21 15:00:00')`, Wednesday): the Daily tab lists three workers created as "Cruz", "Abad" and "Bautista" in the order Abad, Bautista, Cruz, with today's date selected and "All employees" chosen.
- Feature: a worker with a 07:00–11:30 attendance today shows Present, 4.50 h and ₱ 360.00; a worker without attendance shows Absent and dashes; a worker with only a void attendance shows Absent; the summary reads Employees 4 (the three workers and the signed-in Admin), Present 1, Absent 3, Labor cost ₱ 360.00.
- Feature: a worker with a morning and an afternoon attendance shows two rows and is counted once as Present.
- Feature: setting `date` to 2026-10-20 shows that day's presence instead; an invalid date falls back to today; setting `user` shows only that employee.
- Feature: an inactive or archived worker is not listed, unless they have attendance on the selected date.
- Feature: the Daily tab is paginated by employee with rows per page (12 workers and the signed-in Admin → 10 on page 1, 3 on page 2).
- Feature: the By employee tab with no employee shows `data-test="choose-employee"` and no table; choosing a worker with attendance on 2026-10-19 and 2026-10-21 and the range 2026-10-19 to 2026-10-25 lists 7 days, with 19 and 21 Present and the other 5 Absent, Present days 2, Absent days 5, total 9.00 h and ₱ 720.00 at ₱ 80.00/hr (two 4.50 h records).
- Feature: a range longer than 92 days is shortened to 92 days ending at `to` and shows the note.
- Feature: `?tab=employee&employee={id}` opens the By employee tab for that worker; an unknown tab value opens Daily.
- Feature: Present badges have `data-test="presence-present"` and Absent `presence-absent`; neither tab shows "Clocked Out" in the Status column or the word "session".
- Feature (data provider): `/attendance` — admin 200, staff 200, worker 403; guest redirected to login.

**Verify:** log in as Admin → All Attendance; check today's list is alphabetical by last name with Present/Absent; pick yesterday; open "By employee", pick a worker and this week, and check present and absent days; reload and confirm the tab and filters stay; check a phone width of 375 px.

#### Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-20 – Roles and permissions screen

**Goal:** an Admin opens Admin → Roles & Permissions, ticks which permissions the Staff, Warehouseman and Worker roles have, and saves; the menus, pages and actions of every user with that role follow the change at once.

**Depends on:** T-02, T-05, T-06, T-17, T-21, T-22 (build T-21 and T-22 before this ticket)

**Current implementation**

- `database/seeders/RolesAndPermissionsSeeder.php` (T-02, extended by later tickets) holds the PRD section 3 table in `ROLE_PERMISSIONS`. After T-21 and T-22 it has roles `admin`, `staff`, `warehouseman`, `worker` and 15 permissions: `app.sign-in` (T-21), `attendance.clock`, `attendance.view-own`, `attendance.view-all`, `attendance.correct`, `users.manage`, `projects.manage`, `materials.manage`, `material-entries.create`, `expenses.view`, `reports.export`, `devices.manage` (T-11.1), `settings.manage` (T-14.1), `dashboard.overview` (T-15.1), `audit.view` (T-17). `run()` calls `Role::firstOrCreate(...)->syncPermissions($permissions)`, so **every run resets each role to the defaults** — it would wipe out changes made on the new screen and must change.
- `app.sign-in` (T-21) decides who may sign in to the web app: the sign-in page treats a user without it as wrong credentials, and `App\Http\Middleware\EnsureUserCanSignIn` signs out a signed-in user who loses it. Workers do not have it; they clock in at `/kiosk` (which checks `attendance.clock` only).
- `UserFactory::withRole()` runs the seeder when the role does not exist yet (`admin()`, `staff()`, `warehouseman()`, `worker()` states); `tests/Feature/RolesAndPermissionsTest.php` checks each role has exactly the table above after seeding (still true for a fresh seed).
- Every route and Livewire action already checks permissions, not roles: menu items and their route middleware come from `App\Support\Navigation::items()` / `middlewareFor()` (`permission:…`), and components check `Auth::user()->can('…')` in `boot()`. So changing a role's permissions changes what its users can see and do, with no other code change. Two role checks remain and are not affected by this screen: `AdminStaffIdleTimeout` (`hasAnyRole(['admin', 'staff', 'warehouseman'])`) and `MaterialEntryService::canChange()` (`hasRole('admin')` may change any entry).
- `App\Models\User::ROLES` = `['admin', 'staff', 'worker', 'warehouseman']`; T-06 lets the Admin pick a user's role on `/users/create` and `/users/{user}/edit` (`users.manage`, behind `password.confirm`). Roles themselves are not created or renamed in this ticket.
- `spatie/laravel-activitylog` is installed and T-17 (built) writes and shows the audit log; reuse its History panel patterns if a role's history is shown later (not in this ticket).
- Page building blocks to reuse: `<x-page-header>`, `<x-data-card>`, `<x-status-badge>`, `btn-accent`, `flux:checkbox`, `flux:modal`, `Flux::toast()`.

**Build**

- New permission `roles.manage`, Admin only:
  - Add it to `RolesAndPermissionsSeeder::ROLE_PERMISSIONS['admin']`.
  - Change `run()` so it never overwrites saved changes: create missing permissions and roles with `firstOrCreate`; give a role its default permissions only when the role was just created (`wasRecentlyCreated`), and give a permission to its default roles only when the permission was just created. Running the seeder again on an edited database changes nothing; a permission or role added by a later ticket still reaches its defaults once.
- `App\Support\PermissionCatalog` (labels only, no logic): for each permission name, a short label, a one-line description in simple English, and a group, in display order:
  - Access: `app.sign-in` "Sign in to the web app" (description: "Without it the user can only clock in at the kiosk.").
  - Time: `attendance.clock` "Clock in and out", `attendance.view-own` "See own attendance", `attendance.view-all` "See everyone's attendance", `attendance.correct` "Correct attendance".
  - Operations: `projects.manage` "Manage projects", `materials.manage` "Manage materials", `material-entries.create` "Record material purchases", `expenses.view` "See project expenses".
  - Admin: `users.manage` "Manage users and hourly rates", `devices.manage` "Approve devices", `settings.manage` "Change system settings", `reports.export` "Export reports", `dashboard.overview` "See the admin dashboard", `audit.view` "See change history", `roles.manage` "Manage roles and permissions".
  - `PermissionCatalog::all()` returns them grouped; a unit test fails if a permission in the seeder has no catalog entry.
- `App\Services\RolePermissionService`:
  - `EDITABLE_ROLES = ['staff', 'warehouseman', 'worker']`.
  - `matrix(): array<string, list<string>>` — current permission names per role (`admin`, `staff`, `warehouseman`, `worker`).
  - `update(array $grants, User $admin): void` — `$grants` is `['staff' => [...], 'warehouseman' => [...], 'worker' => [...]]`. Inside a DB transaction: reject unknown roles or permission names (`ValidationException`); the `admin` role is never changed (it always keeps every permission, including `app.sign-in`, so an Admin can never lock everyone out); `roles.manage` can never be given to a non-admin role; `syncPermissions()` only on roles whose set actually changed; then `app(PermissionRegistrar::class)->forgetCachedPermissions()`.
  - `restoreDefaults(User $admin): void` — sets `staff`, `warehouseman` and `worker` back to `RolesAndPermissionsSeeder::ROLE_PERMISSIONS` through `update()`.
  - Each changed role writes one activity: `activity('roles')->performedOn($role)->causedBy($admin)->withProperties(['old' => [...], 'new' => [...]])->log('Changed permissions')` (PRD 8 audit).
- Livewire `App\Livewire\Roles\Index` (class in `app/Livewire/Roles/Index.php`, view `resources/views/livewire/roles/index.blade.php`), `#[Title('Roles & Permissions')]`:
  - `boot()`: `abort_unless(Auth::user()?->can('roles.manage'), 403)`; `save()` and `restoreDefaults()` also run behind that check.
  - `public array $grants` (role → permission → bool) loaded from `matrix()`; `#[Computed] hasChanges` compares it with the saved matrix; `save()` calls `update()`, reloads `$grants`, and toasts "Permissions saved. Users see the change on their next page load."; `discard()` reloads the saved matrix.
  - When a save removes `app.sign-in` from a role, show a confirm `flux:modal` first: "Users with this role will be signed out and can only clock in at the kiosk. Continue?"
- Menu and route: add to `Navigation::items()` `['label' => 'Roles & Permissions', 'url' => 'roles', 'route' => 'roles.index', 'group' => 'Admin', 'icon' => 'shield-check', 'permissions' => ['roles.manage'], 'component' => Roles\Index::class, 'middleware' => ['password.confirm']]` (after Users, before Devices). The route is registered by the existing loop in `routes/web.php`.
- Page design (standard pattern, light theme, brand tokens only):
  - `<x-page-header>` "Roles & Permissions", description "Choose what each role can see and do. Admin always has every permission." Actions on the right: "Restore defaults" (secondary button, opens a confirm `flux:modal`: "Set Staff, Warehouseman and Worker back to the standard permissions?") and "Save changes" (`btn-accent`, disabled until `hasChanges`).
  - The matrix inside `<x-data-card>`: a `flux:table` with columns Permission (label in bold, description below in `text-zinc-500`), Admin, Staff, Warehouseman, Worker (centered `flux:checkbox`), with a group heading row per group (Access / Time / Operations / Admin, small uppercase, `bg-brand-page`). The Admin column is always checked and disabled with a lock icon and the tooltip "Admin always has every permission"; the Staff, Warehouseman and Worker boxes on the `roles.manage` row are unchecked and disabled ("Only Admin can manage roles"). This is a fixed settings grid of 16 rows, so it is not paginated (exception to the rows-per-page rule).
  - Phone (`md:hidden`): one card per permission with its label, description and four labeled checkboxes (Admin / Staff / Warehouseman / Worker) in a 2 × 2 grid.
  - While `hasChanges`, a sticky bar at the bottom of the card: "You have unsaved changes" with "Discard" and "Save changes".
- Update existing tests that list every menu route or every permission so they include `roles.index` / `roles.manage` (e.g. `NavigationTest`, `RouteAuthorizationTest`, `RolesAndPermissionsTest`).

**Acceptance criteria**

- [ ] Admin sees "Roles & Permissions" under Admin in the sidebar; Staff and Warehouseman do not, and get 403 on `/roles`; a worker cannot sign in (T-21).
- [ ] Ticking "Manage materials" for Warehouseman and saving lets a warehouseman open `/materials` (200) and shows Materials in their menu; unticking it and saving gives 403 again.
- [ ] Ticking "Sign in to the web app" for Worker and saving lets a worker sign in on `/login`; unticking it (after the confirm) signs signed-in workers out on their next page load, and the kiosk keeps working for them either way.
- [ ] The Admin column cannot be changed, and `roles.manage` cannot be given to Staff, Warehouseman or Worker, even with a tampered Livewire request.
- [ ] "Restore defaults" puts Staff, Warehouseman and Worker back to exactly the PRD section 3 table.
- [ ] Running `php artisan db:seed --class=RolesAndPermissionsSeeder` after a change keeps the change.
- [ ] Each saved change to a role is in `activity_log` with the Admin as causer and the old and new permission lists.

**Tests**

- Unit: every permission in `RolesAndPermissionsSeeder::ROLE_PERMISSIONS` has a `PermissionCatalog` entry with a label, description and group, and the catalog has no extra names (16 entries).
- Feature (data provider): `/roles` — admin 200 (after password confirmation), staff 403, warehouseman 403, a signed-in worker redirected to `/login`; guest redirected to `/login`.
- Feature: after a fresh seed, admin has all 16 permissions including `roles.manage` and `app.sign-in`; staff, warehouseman and worker match the PRD table (update `RolesAndPermissionsTest`).
- Feature: give `staff` an extra permission with `RolePermissionService::update()`, run the seeder again, and the extra permission is still there.
- Feature: Livewire — tick `grants.warehouseman.materials.manage`, `save()` → warehouseman can open `/materials`; untick and save → 403.
- Feature: Livewire — tick `grants.worker.app.sign-in`, `save()` → a worker can sign in on `/login`; untick and save → a signed-in worker is redirected to `/login` on the next request.
- Feature: Livewire — setting `grants.admin.users.manage` or `grants.admin.app.sign-in` to false, or `grants.staff.roles.manage` / `grants.warehouseman.roles.manage` to true, and calling `save()` leaves all of them unchanged.
- Feature: `update()` with an unknown role or permission name throws a validation error and changes nothing.
- Feature: `restoreDefaults()` after changes gives Staff, Warehouseman and Worker exactly the PRD table.
- Feature: one save that changes Staff writes one `activity_log` row with `causer_id` = the admin and properties `old` and `new`.
- Feature: "Save changes" is disabled with no changes, enabled after ticking a box, and `discard()` restores the saved state.
- Feature: a staff or warehouseman user calling the component's `save()` directly gets 403.

**Verify:** log in as Admin → Admin → Roles & Permissions; tick "Manage materials" for Warehouseman and save; log in as a warehouseman in another browser and see Materials in the menu; untick, save, refresh and confirm it is gone; tick "Sign in to the web app" for Worker, confirm a worker can sign in, then restore defaults; check a phone width of 375 px.

#### Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-14.1 – System settings page

**Goal:** an Admin opens Admin → System Settings and changes every system value on one page (photo and approved-device rules, markup rate, flag time, kiosk sign-in time, idle logout, login lockout, device clean-up); nothing is set in `.env` or fixed in code any more.

**Depends on:** T-14 (the `settings` table and `App\Support\Settings::get()`), T-13, T-11.1, T-10.2, T-10.1, T-04

**Current implementation**

- T-14 adds the `settings` table (`key` string primary, `value` string), `App\Support\Settings::get(string $key, ?string $default = null)` and the row `material_markup_rate = 0.20`; `ProjectMaterialEntry` copies the rate on `saving`. There is no screen for it.
- `config/attendance.php` reads two values from `.env`. Neither key is in `.env.example`. `phpunit.xml` lines 24–25 set both to `false` for tests:
  - `require_photo` = `env('ATTENDANCE_REQUIRE_PHOTO', true)`, read only through `App\Support\AttendancePhotos::required()` (T-10.2)
  - `require_approved_device` = `env('ATTENDANCE_REQUIRE_APPROVED_DEVICE', true)`, read only through `App\Services\DeviceService::required()` (T-11.1)
- Values fixed in code:
  - `App\Services\AttendanceService::FLAG_AFTER_HOURS = 12`, used by `flagOpen()` (T-13). The text "more than 12 hours" appears in `resources/views/livewire/attendance/partials/needs-correction.blade.php` and in the `attendance:flag-open` purpose in `routes/console.php`.
  - `App\Livewire\Attendance\Kiosk::VERIFIED_FOR_SECONDS = 120`, used by `verifiedUser()` (T-10.1).
  - `App\Http\Middleware\AdminStaffIdleTimeout::IDLE_MINUTES = 30`, used for the check and the "logged out after :minutes minutes" message (T-04).
  - `App\Support\Auth\LoginRateLimiter::MAX_ATTEMPTS = 5` and `LOCK_SECONDS = 15 * 60` (T-04). The kiosk (`App\Services\KioskService`) uses the same limiter, and `App\Http\Responses\LockoutResponse` already shows the minutes left from `availableIn()`.
  - `App\Services\DeviceService::prunePending()` archives pending device requests with `last_seen_at` older than `now()->subDays(30)`, run daily by `devices:prune-pending` (T-11.1).
- Tests switch the two `.env` values with `config([...])`: `tests/Unit/AttendancePhotosTest.php`, `tests/Feature/Attendance/AttendancePhotoTest.php` and `tests/Feature/Devices/DeviceAccessTest.php`.
- `/settings` is already taken: `routes/settings.php` redirects it to the user's own `/settings/profile` and `/settings/security`. The new page needs its own URL.
- Permissions are in `RolesAndPermissionsSeeder::ROLE_PERMISSIONS`; the Admin menu items are in `App\Support\Navigation::items()`. Users and Devices are under Admin, and Users uses `'middleware' => ['password.confirm']`.
- The app is not deployed yet, so no existing `.env` values need to be copied: the `.env` keys and `config/attendance.php` are removed.
- Not settings (kept in code on purpose): the per-save password limit in `App\Livewire\Concerns\ConfirmsPassword` (5 a minute) and `DeviceService::REQUESTS_PER_HOUR`. These are abuse limits, not business rules.

**Build**

- `App\Support\SettingsCatalog` (definitions only, no logic). Each setting has `key`, `label`, a one-line `description` in simple English, `group`, `type` (`bool` | `int` | `percent`), `default` (stored string), `min` and `max` (for `int` and `percent`) and `unit` ("hours", "seconds", "minutes", "days", "%", "wrong passwords"). In display order:
  - **Attendance**
    - `attendance_require_photo`: bool, default `1`, "Require a photo on clock in and out". The text says the photo is taken on /clock and the kiosk.
    - `attendance_require_approved_device`: bool, default `1`, "Allow clock in and out only on approved devices"
    - `attendance_flag_after_hours`: int, default `12`, 1–24 hours, "Flag attendance not clocked out after"
    - `kiosk_verified_seconds`: int, default `120`, 30–600 seconds, "Time to press Clock In or Clock Out after signing in at the kiosk"
  - **Materials**
    - `material_markup_rate`: percent, default `0.20`, 0–100 %, "Markup on material purchases". The text says it applies to new entries only.
  - **Security**
    - `idle_logout_minutes`: int, default `30`, 5–120 minutes, "Log out Admin and Staff after this much inactivity"
    - `login_max_attempts`: int, default `5`, 3–10 wrong passwords, "Lock an account after"
    - `login_lockout_minutes`: int, default `15`, 5–60 minutes, "Lock for"
  - **Devices**
    - `device_prune_pending_days`: int, default `30`, 7–365 days, "Archive device requests not seen for"
  - `SettingsCatalog::all()` returns the settings grouped; `SettingsCatalog::find(string $key)` returns one or null.
- Extend `App\Support\Settings` (from T-14):
  - `get()` falls back to the catalog default when there is no row (when `$default` is null), so a fresh database works with no seeding.
  - Add typed readers: `bool(string $key): bool` (`'1'` → true), `int(string $key): int` and `string(string $key): string`.
  - All rows are read once and cached: `Cache::rememberForever('settings', …)`, plus a static copy for the request.
  - `set(string $key, string $value): void` does an upsert and forgets the cache.
  - `fake(array $values): void` and `clearFake(): void` are an in-memory override for tests; `set()` drops the override for that key.
- Percent conversion in `App\Support\Settings` with integers only, no floats. A percent with up to 2 decimals in hundredths of a percent equals the rate in ten-thousandths:
  - `Settings::percentToRate(string $percent): string`: "20" → "0.2000", "12.5" → "0.1250", "0.25" → "0.0025", "0" → "0.0000", "100" → "1.0000"
  - `Settings::rateToPercent(string $rate): string`: "0.20" → "20", "0.1250" → "12.5", "0.0025" → "0.25", "1.0000" → "100" (trailing zeros dropped)
- `App\Services\SystemSettingsService`:
  - `values(): array<string, string>` returns every catalog key with its current value; percent values are shown as percent strings.
  - `update(array $input, User $admin): void`
    - Checks `$admin->can('settings.manage')` (403) and validates against the catalog: bool is `boolean`; int is `integer|between:min,max`; percent is `regex:/^\d{1,3}(\.\d{1,2})?$/` plus `0–100`. Unknown keys fail with a `ValidationException` (keys `values.<key>`).
    - Inside `DB::transaction()` it saves only the keys whose value changed (percent through `percentToRate()`).
    - It writes one activity per save that changed something: `activity('settings')->causedBy($admin)->withProperties(['old' => [...changed keys], 'new' => [...]])->log('Changed settings')` (PRD 8 audit).
  - `restoreDefaults(User $admin): void` sends every catalog default through `update()`.
- Point every reader at the settings and remove the old sources:
  - `AttendancePhotos::required()` → `Settings::bool('attendance_require_photo')`
  - `DeviceService::required()` → `Settings::bool('attendance_require_approved_device')`
  - `AttendanceService::flagOpen()` → `now()->subHours(Settings::int('attendance_flag_after_hours'))`. Remove `FLAG_AFTER_HOURS`. In `needs-correction.blade.php`, say "more than :hours hours" with the setting. Change the command purpose to "Flag attendance records still Clocked In past the flag time in System Settings".
  - `Kiosk::verifiedUser()` → `Settings::int('kiosk_verified_seconds')`. Remove `VERIFIED_FOR_SECONDS`.
  - `AdminStaffIdleTimeout` → `Settings::int('idle_logout_minutes')` for the check and the message. Remove `IDLE_MINUTES`.
  - `LoginRateLimiter` → `Settings::int('login_max_attempts')` and `Settings::int('login_lockout_minutes') * 60`. Remove `MAX_ATTEMPTS` and `LOCK_SECONDS`. The login page and the kiosk follow automatically.
  - `DeviceService::prunePending()` → `now()->subDays(Settings::int('device_prune_pending_days'))`. Change the command purpose to "…not seen for the days set in System Settings".
  - Delete `config/attendance.php`; remove `ATTENDANCE_REQUIRE_PHOTO` and `ATTENDANCE_REQUIRE_APPROVED_DEVICE` from `phpunit.xml`. Update comments that mention `.env` or "a Settings screen can take over later".
  - `Tests\TestCase::setUp()` calls `Settings::fake(['attendance_require_photo' => '0', 'attendance_require_approved_device' => '0'])`, keeping today's test defaults. Replace the `config(['attendance.…' => …])` calls in the three test files with `Settings::fake([...])`.
- New permission `settings.manage`, Admin only: add it to `RolesAndPermissionsSeeder::ROLE_PERMISSIONS['admin']`, and update the tests that list every permission (`RolesAndPermissionsTest`).
- Livewire `App\Livewire\SystemSettings\Index` (class in `app/Livewire/SystemSettings/Index.php`, view in `resources/views/livewire/system-settings/index.blade.php`), `#[Title('System Settings')]`:
  - `boot()`: `abort_unless(Auth::user()?->can('settings.manage'), 403)`. `save()` and `restoreDefaults()` call the service, which checks again.
  - `public array $values` (key → string) is loaded from `values()`. `#[Computed] hasChanges` compares it with the saved values.
  - `save()` calls `update()`, reloads `$values` and shows the toast "Settings saved. They apply to new actions from now on." `discard()` reloads the saved values.
- Menu and route: add to `Navigation::items()` after Devices and before Reports: `['label' => 'System Settings', 'url' => 'system-settings', 'route' => 'system-settings.index', 'group' => 'Admin', 'icon' => 'cog-6-tooth', 'permissions' => ['settings.manage'], 'component' => SystemSettings\Index::class, 'middleware' => ['password.confirm']]`. The loop in `routes/web.php` registers it. Update `NavigationTest` and `RouteAuthorizationTest`.
- Page design (light theme, brand tokens only):
  - `<x-page-header>` "System Settings", with the description "Rules for attendance, materials, sign-in and devices. Changes apply to new actions only."
  - Header actions: "Restore defaults" (secondary; confirm with a `flux:modal` saying "Set every setting back to its default?") and "Save changes" (`btn-accent`, disabled until `hasChanges`).
  - One `<x-data-card>` per group (Attendance, Materials, Security, Devices) with a small uppercase heading. Each setting is one row: the label in bold, the description in `text-zinc-500`, and the default as "Default: 12 hours".
    - bool: a `flux:switch`
    - int and percent: a `flux:input type="number"` (`step="1"` or `step="0.01"`) with the unit after it and `flux:error` under it
  - Rows stack on phones: the text, then the control at full width.
  - While `hasChanges`, a sticky bar at the bottom shows "You have unsaved changes" with "Discard" and "Save changes".
  - This is a fixed form, not a table, so it is not paginated.

**Acceptance criteria**

- [ ] Admin sees "System Settings" under Admin in the sidebar. Staff and Worker do not, and get 403 on `/system-settings`. Admin is asked for their password first, as on Users.
- [ ] On a fresh database, every setting shows its default: photo on, approved device on, 12 hours, 120 seconds, 20 %, 30 minutes, 5 wrong passwords, 15 minutes, 30 days.
- [ ] Turning "Require a photo" off and saving lets `/clock` clock in without a photo; turning it on asks for one again. The same goes for "approved devices only" and the Request access screen.
- [ ] Markup changed from 20 to 25 %: a new material entry stores `markup_rate` 0.2500, and an entry saved earlier at 0.20 still totals ₱3,600.00.
- [ ] Flag time set to 8 hours: an attendance open 9 hours is flagged by `attendance:flag-open`, and one open 7 hours is not.
- [ ] Lockout set to 3 attempts for 10 minutes: the 3rd wrong password locks the login, and the message says 10 minutes.
- [ ] Out-of-range values (0 hours, 25 hours, 101 %, 12.345 %, "abc") are rejected with a message under the field, and nothing is saved.
- [ ] Each save that changes something writes one `activity_log` row (log `settings`, causer the Admin) with only the changed keys in `old` and `new`.
- [ ] `config/attendance.php` is gone, and `.env` has no setting the app reads for these rules.

**Tests**

- Unit (data provider): `Settings::percentToRate` "20" → "0.2000", "12.5" → "0.1250", "0.25" → "0.0025", "0" → "0.0000", "100" → "1.0000"; `Settings::rateToPercent` "0.20" → "20", "0.1250" → "12.5", "0.0025" → "0.25", "1.0000" → "100".
- Unit: every `SettingsCatalog` entry has a label, description, group, type and a default inside its min–max. Keys are unique.
- Unit: `AttendancePhotos::required()` follows `Settings::fake()` (rewrite of `AttendancePhotosTest`).
- Feature (data provider): `/system-settings` gives admin 200 after password confirmation, staff 403 and worker 403; a guest is sent to login.
- Feature: a fresh database returns the catalog defaults from `Settings::get()` and the typed readers with no rows. `set()` then `get()` returns the new value, also after the cache is cleared.
- Feature: Livewire — change `values.attendance_flag_after_hours` to 8 and `save()` → `Settings::int()` returns 8. Travel 9 hours and run `attendance:flag-open` → flagged; another attendance open 7 hours stays open.
- Feature: markup 25 % saved as `0.2500`; the old entry keeps ₱3,600.00 (30.00 × 100 at 0.20); a new entry of 30.00 × 100 totals ₱3,750.00.
- Feature: kiosk sign-in time set to 60 seconds — travel 61 seconds after verify, and Clock In sends the worker back to step 1.
- Feature: idle logout set to 10 minutes — an Admin idle for 11 minutes is logged out, and the message says 10 minutes. A Worker is not logged out.
- Feature: lockout set to 3 attempts for 10 minutes — the login is locked after the 3rd wrong password with "10 minutes", and the kiosk shares the lock.
- Feature: device clean-up set to 7 days — a pending request last seen 8 days ago is archived by `devices:prune-pending`, and one seen 6 days ago is not.
- Feature: validation (data provider) — 0 and 25 hours, 29 and 601 seconds, -1, 101 and 12.345 %, 2 and 11 attempts, "abc", and an unknown key are each rejected, and no setting changes.
- Feature: one save changing two settings writes one `activity_log` row with `causer_id` = the admin and those two keys in `old` and `new`. A save with no change writes none.
- Feature: `restoreDefaults()` puts every setting back to its catalog default.
- Feature: "Save changes" is disabled with no changes and enabled after a change, and `discard()` restores the saved values.
- Feature: a staff user calling the component's `save()` or the service's `update()` directly gets 403.
- Update the existing tests: `AttendancePhotoTest` and `DeviceAccessTest` use `Settings::fake()`; tests that used `IDLE_MINUTES`, `VERIFIED_FOR_SECONDS`, `MAX_ATTEMPTS` or `FLAG_AFTER_HOURS` use the default values (30, 120, 5, 12). Keep their expected values the same.

**Verify:** log in as Admin → Admin → System Settings. Confirm your password, turn "Require a photo" off and save. Clock in on `/clock` without a photo. Change the markup to 25 % and record a material entry. Type 25 in the flag hours and see the error. Check the Activity log row. Check a phone width of 375 px.

## Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-15.1 – Dashboard and remove page cards

**Goal:** everyone lands on a new Dashboard at the top of the menu: Admin sees today's key numbers and Today's Attendance for every employee; Staff and Workers see their own recent attendance with a Clock In / Clock Out shortcut. The menu pages lose their rows of stat cards but keep their description, filters and tables.

**Depends on:** T-15 (Material Entries page, adds cards this ticket removes), T-13 (flagged count), T-11.4 (Daily attendance list), T-11.1 (devices)

**Current implementation**

- After login everyone lands on Clock In/Out:
  - `routes/web.php` sends `/` to `route('clock')`
  - `config/fortify.php` has `'home' => '/clock'`
  - The sidebar logo links to `route('clock')` (`resources/views/layouts/app/sidebar.blade.php` line 9)
  - There is no dashboard; `NavigationTest::testTheStarterKitDashboardIsGone` asserts `/dashboard` is 404.
- The menu comes from `App\Support\Navigation::items()`, grouped by `group` ("Attendance", "Operations", "Administration"). The sidebar renders one `flux:sidebar.group` with a heading per group (`groupedFor()`), and `routes/web.php` registers one route per item with `Navigation::middlewareFor()`.
- Rows of `<x-stat-card>` on menu pages, each fed by a computed property:
  - All Attendance, Daily attendance tab (`resources/views/livewire/attendance/partials/daily-tab.blade.php` lines 5–8): Employees, Present, Absent, Labor cost, from `Attendance\Index::dailySummary()` → `AttendanceHistoryService::dailySummary()`.
  - All Attendance, By employee tab (`partials/employee-tab.blade.php` lines 63–66): Present days, Absent days, Total hours, from `Attendance\Index::employeeSummary()` → `AttendanceHistoryService::employeeSummary()`.
  - My Attendance (`resources/views/livewire/attendance/mine.blade.php` lines 6–10): Present days, Absent days, Total hours, from `Attendance\Mine::totals()`.
  - Projects (`projects/index.blade.php`): Total, Ongoing, On hold, Completed, from `Projects\Index::summary()`.
  - Materials (`materials/index.blade.php`): Total, Active, Inactive, from `Materials\Index::summary()`.
  - Users (`users/index.blade.php`): Total, Active, Inactive, Workers vs admins, from `Users\Index::summary()`.
  - Devices (`devices/index.blade.php`): Pending requests, Approved, Blocked, from `Devices\Index::summary()`.
  - Material Entries (T-15, `material-entries/index.blade.php`): Entries, Markup, Total cost, from `MaterialEntries\Index::totals()`. The same `totals` also feed the table's totals row.
- The Import Attendance result cards (Rows read, Imported, Not imported in `attendance/import.blade.php`) describe one upload, not the page. They stay.
- Reusable pieces:
  - `AttendanceHistoryService::daily($date, $userId, $projectId, $sortBy, $perPage)`: one row per employee on a date, by last name, Present / Absent / Rest Day, absent employees included
  - `AttendanceHistoryService::employeeDays($userId, $from, $to, $perPage)`: one row per date, newest first
  - `AttendanceHistoryService::dailySummary()` and `flaggedCount()`
  - `AttendanceService::openSessionFor()` and `flaggedFor()`
  - `App\Support\AttendanceDay` and the row partials `day-cells`, `day-worked`, `day-remarks`, `presence-badge`
  - `flagged-notice`, `<x-stat-card>`, `<x-data-card>`, `<x-empty-state>`, `<x-table-footer>`, `WithPerPage`
- Device statuses: `Device::STATUS_PENDING`.
- CLAUDE.md and `docs/TICKETS.md` ("Page design") still say "list pages add a row of `<x-stat-card>`s". T-20 (not built) plans three role cards.

**Build**

- New permission `dashboard.overview`, Admin only, in `RolesAndPermissionsSeeder::ROLE_PERMISSIONS['admin']`. It decides which dashboard a user sees.
- `App\Services\DashboardService`:
  - `overview(): array{clocked_in: int, present: int, employees: int, needs_correction: int, pending_devices: int}` for today (Asia/Manila):
    - `clocked_in`: users with an `open` attendance now
    - `present` and `employees`: from `AttendanceHistoryService::dailySummary(today, null, null)`
    - `needs_correction`: `AttendanceHistoryService::flaggedCount()`
    - `pending_devices`: devices with `status = pending`, not archived
  - `todaysAttendance(int $perPage)`: `AttendanceHistoryService::daily(today, null, null, 'name', $perPage)`, every employee by last name, including those not clocked in yet.
  - `myRecentDays(User $user, int $perPage)`: `AttendanceHistoryService::employeeDays($user->id, today − 13 days, today, $perPage)`. That is the last 14 days, newest first, today on top.
- Livewire `App\Livewire\Dashboard` (class in `app/Livewire/Dashboard.php`, view in `resources/views/livewire/dashboard.blade.php`), `#[Title('Dashboard')]`, `use WithPerPage`:
  - `boot()`: `abort_unless(Auth::user()?->can('attendance.view-own'), 403)`.
  - Users with `dashboard.overview` see the **Admin dashboard**:
    - `<x-page-header>` "Dashboard", with the description "Today at a glance, :date." (e.g. "Thursday, Nov 19, 2026").
    - A row of four `<x-stat-card>`s, each a link:
      - "Clocked in now" (value `clocked_in`, note "Working right now") → `/attendance`
      - "Present today" (value ":present of :employees") → `/attendance`
      - "Needs correction" (amber when above 0, note "Not clocked out") → `/attendance?needs_correction=1`
      - "Pending device requests" → `/devices?status=pending`
    - `<x-data-card>` titled "Today's Attendance", with no filters:
      - The same rows as the Daily attendance tab: Name with avatar, Morning, Afternoon, Worked time, Status (Present / Absent / Rest Day), Remarks.
      - Read-only, with no Correct menu.
      - Stacked cards on phones, `<x-table-footer>` with rows per page (10 / 25 / 50 / 100, default 10).
      - A "Open All Attendance" link in the card header.
    - Extract the Daily tab's table rows into one partial (`resources/views/livewire/attendance/partials/daily-table.blade.php`) used by both pages. The Daily tab keeps its Correct menu through a `correctable` flag.
  - Everyone else sees the **My dashboard** (Staff and Worker):
    - `<x-page-header>` "Dashboard", with the description "Your attendance for the last 14 days."
    - The `flagged-notice` partial (T-13).
    - A clock card:
      - When Clocked In: "Clocked In since 7:02 AM · {project}" with a large "Clock Out" button.
      - Otherwise: "Not clocked in" with a large "Clock In" button (`btn-accent`).
      - Both buttons link to `/clock`, shown only with `attendance.clock`.
    - `<x-data-card>` titled "My Attendance", with no filters:
      - `myRecentDays()` rows with the My Attendance columns: Date, Morning, Afternoon, Worked time, Status, Remarks. Hours only, no peso amounts and no photos.
      - Newest first, stacked cards on phones, `<x-table-footer>`.
      - A "See all in My Attendance" link.
- Menu and landing:
  - Add the first item to `Navigation::items()`: `['label' => 'Dashboard', 'url' => 'dashboard', 'route' => 'dashboard', 'group' => '', 'icon' => 'home', 'permissions' => ['attendance.view-own'], 'component' => Dashboard::class]`.
  - Items with `group => ''` render first, with no group heading (`sidebar.blade.php`). `Navigation::breadcrumbs()` leaves out the empty group crumb.
  - `/` sends signed-in users to `route('dashboard')`. Set `config/fortify.php` `'home' => '/dashboard'`. The sidebar logo links to `route('dashboard')`. The topbar Clock In/Out button stays.
- Remove the stat-card rows, keeping each page's header, description, filters, chips and table:
  - Daily attendance and By employee tabs: delete `Attendance\Index::dailySummary()` and `employeeSummary()`.
  - My Attendance: delete `Mine::totals()`.
  - Projects, Materials, Users, Devices: delete each component's `summary()`.
  - Material Entries: remove the three cards; keep `totals()` for the totals row.
  - Keep `AttendanceHistoryService::dailySummary()` (the dashboard uses it) and `employeeSummary()` (T-18 reports).
- Update the design rule:
  - In CLAUDE.md and the "Project conventions" in `docs/TICKETS.md`, change "list pages add a row of `<x-stat-card>`s, a filter toolbar card …" to "list pages add a filter toolbar card … (stat cards only on the Dashboard)".
  - In `docs/tickets/T-20-roles-and-permissions-screen.md`, drop its row of three stat cards. Add `dashboard.overview` "See the admin dashboard" (Administration) to its permission list.
- Wording: never "session" or "duty". Use "Clocked In", "Clocked Out", "attendance", and the statuses Present / Absent / Rest Day.

**Acceptance criteria**

- [ ] After logging in, Admin, Staff and Worker land on `/dashboard`. "Dashboard" is the first menu item, above the Attendance group, with no group heading.
- [ ] Admin's dashboard shows four cards with today's numbers:
  - Clocked in now 2
  - Present today "3 of 5"
  - Needs correction 1
  - Pending device requests 1

  This is for 5 active employees, 3 with attendance today (2 still Clocked In), 1 flagged attendance and 1 pending device. Each card opens its page.
- [ ] "Today's Attendance" lists all 5 employees by last name, including the 2 who have not clocked in (Absent, or Rest Day on their rest day), with the same Morning / Afternoon / Worked time as the Daily attendance tab, paginated 10 per page.
- [ ] A Worker's dashboard shows only their own attendance for the last 14 days, newest first (today on top), with no other employee's name. A "Clock In" button shows when not clocked in; "Clocked In since …" and a "Clock Out" button show when clocked in.
- [ ] Staff see the same personal dashboard as Workers, not the admin cards. A Staff user changing nothing in the URL cannot reach the admin numbers.
- [ ] No `<x-stat-card>` remains on All Attendance (both tabs), My Attendance, Projects, Materials, Users, Devices or Material Entries. Their descriptions, filters, chips and tables still work. The Import Attendance result cards still show after an upload.
- [ ] Nothing on screen says "session".

**Tests**

- Feature (data provider): `/dashboard` returns 200 for admin, staff and worker; a guest is sent to login.
- Feature: logging in redirects to `/dashboard`; `/` redirects a signed-in user to `/dashboard`. Update `NavigationTest`:
  - The old "dashboard is gone" test becomes "Dashboard is the first menu item for every role".
  - Add `dashboard` to `ALL_ITEMS` and `RouteAuthorizationTest::pages()`.
- Feature: `RolesAndPermissionsTest`: admin also has `dashboard.overview`; 13 permissions and 22 `role_has_permissions` rows after seeding.
- Feature: `DashboardService::overview()` with the acceptance data (travel to 2026-10-21 15:00) returns `['clocked_in' => 2, 'present' => 3, 'employees' => 5, 'needs_correction' => 1, 'pending_devices' => 1]`. Archived devices and void attendance are not counted.
- Feature: the admin dashboard shows the four cards with those values, and "Today's Attendance" lists every employee by last name, absent ones included. Check a Rest Day employee and the 11th employee on page 2 with rows per page 10.
- Feature: the Staff and Worker dashboards show only their own rows for the last 14 days, newest first:
  - Another worker's name is not visible.
  - The admin cards are not visible to Staff.
  - "Clock In" shows when not clocked in; "Clocked In since 7:02 AM" and "Clock Out" when clocked in.
  - The flagged notice shows for a flagged attendance.
  - `assertDontSeeText('session')`.
- Feature: each page with removed cards no longer renders `<x-stat-card>` markup (`data-test="stat-card"` or its classes): All Attendance (both tabs), My Attendance, Projects, Materials, Users, Devices, Material Entries. Its filters still filter. The Import result still shows "Rows read".
- Update existing tests without changing their expected values:
  - Assertions on removed component properties move to the service methods that compute them, with the same values:
    - `AllAttendanceTest`, `RestDayStatusTest`, `ShiftCountingTest`: `dailySummary` and `employeeSummary` → `AttendanceHistoryService::dailySummary()` and `employeeSummary()`
    - `MyAttendanceTest`: `totals` → `employeeSummary()`
  - Count assertions that only fed the removed cards are deleted:
    - `MaterialsIndexTest` line 86
    - `ProjectsIndexTest` line 141
    - `UsersIndexTest` line 125

**Verify:**
1. Log in as Admin: you land on Dashboard, with the four cards and Today's Attendance.
2. Click "Needs correction": All Attendance opens filtered.
3. Log in as a worker on a phone (375 px): see your last 14 days and a big Clock In button.
4. Open All Attendance, My Attendance, Projects, Materials, Users, Devices and Material Entries: no card row, and filters still work.

## Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

---

### T-16.1 – Late on attendance tables

**Goal:** every attendance table shows how late each employee was on each day, in hours like Worked time ("0.42 h"), measured against the shift saved on the attendance at clock-in, with a Late total on the Total rows.

**Depends on:** T-11.2 (user shifts), T-11.3 (shift saved on the attendance, counted minutes), T-11.4 (Morning / Afternoon day tables), T-14.1 (System Settings)

**Current implementation**

- The shift is saved on each attendance at clock-in (T-11.3):
  - Column `attendances.shift_windows` (JSON, cast `array`): a list of `{start, end}` date-times for that work date. `null` means Flexible (no shift), `[]` means a rest day.
  - Windows are built by `UserShiftService::windows()` (One shift a day: one window, night shifts end the next day; Two shifts a day: morning and afternoon windows).
  - `App\Support\Costing\ShiftMinutes::counted()` counts only the minutes inside the windows. `minutes_worked`, `hours_worked` and `labor_cost` already leave out time before the shift starts, so late minutes are already unpaid.
- The day tables:
  - `App\Support\AttendanceDay` wraps one person's non-void attendance on one day. It provides `hours()`, `uncountedMinutes()`, `shiftLabel()` and `open()`.
  - `resources/views/livewire/attendance/partials/day-cells.blade.php` renders the Morning In, Morning Out, Afternoon In, Afternoon Out and Worked time cells (Worked time via `day-worked.blade.php`).
  - `day-cells` is used by:
    - `partials/daily-table.blade.php`: All Attendance › Daily attendance, and the Dashboard's Today's Attendance
    - `partials/employee-tab.blade.php`: All Attendance › By employee
    - `partials/my-days-table.blade.php`: My Attendance, and the Dashboard's personal My Attendance
  - Each table has phone cards (`md:hidden`).
- Hours format:
  - `App\Support\Costing\LaborCost::hoursForMinutes(int $minutes)` turns minutes into hours with two decimals, rounded half-up (260 → "4.33").
  - Worked time shows as `"{hours} h"`.
- Total rows:
  - `AttendanceHistoryService::employeeSummary()` returns `present_days`, `absent_days`, `hours` and `labor_cost` over the range.
  - `Attendance\Mine::totals()` and `Attendance\Index::employeeSummary()` use it. `my-days-table` takes `$totalHours`; `employee-tab` has its own Total row.
- System Settings (T-14.1):
  - `App\Support\SettingsCatalog` lists each setting (key, label, description, group, type, default, min, max, unit).
  - `App\Support\Settings::int()` reads a value.
  - `SystemSettingsService` validates and logs changes.
  - The page is Admin only (`settings.manage`).
- Late does not exist anywhere yet: no column, no helper, no setting.

**Build**

1. **`App\Support\Lateness` (new, pure, no database).** Late minutes of one day.

   ```php
   /**
    * @param  iterable<Attendance>  $attendances  the day's non-void attendance (clock_in_at, clock_out_at|null)
    * @param  array<int, array{start: string, end: string}>|null  $windows  the shift saved at clock-in; null = Flexible, [] = rest day
    */
   public static function minutes(iterable $attendances, ?array $windows, int $graceMinutes, CarbonInterface $now): int
   ```

   Rules:
   - Flexible (`null`), a rest day (`[]`), or no attendance → 0.
   - For each shift window `[start, end]`, take the attendance that overlaps it: `clock_in_at < end` and `(clock_out_at ?? $now) > start`.
     - **No attendance overlaps the window** (the employee skipped it) → 0 for that window. A missed window is not late.
     - **One of them clocked in at or before `start`** (on time, or still Clocked In from the morning through lunch) → 0.
     - **Otherwise** late = whole minutes from `start` to the earliest `clock_in_at` among them, seconds dropped (8:15:59 → 15).
   - Grace period: a window's late minutes that are less than or equal to `$graceMinutes` become 0. Above it, the full minutes count (grace 5, late 7 → 7).
   - Return the sum over the windows.
   - Returning to work after a break inside the same window is not late (8:00–10:00, then 10:30–12:00 → 0).

2. **New setting in `SettingsCatalog`**, group Attendance:

   ```php
   [
       'key' => 'attendance_late_grace_minutes',
       'label' => 'Late grace period',
       'description' => 'Clocking in up to this many minutes after the shift starts is not late. 0 counts every minute.',
       'group' => 'Attendance',
       'type' => 'int',
       'default' => '0',
       'min' => 0,
       'max' => 60,
       'unit' => 'minutes',
   ],
   ```

   It shows on the System Settings page with the existing validation and activity log. No migration is needed: settings fall back to the catalog default.

3. **`AttendanceDay`.** Add these methods:
   - `lateMinutes(): int` calls `Lateness::minutes()` with:
     - the day's attendance
     - the shift from the first attendance whose `shift_windows` is not `null` (otherwise `null`)
     - `Settings::int('attendance_late_grace_minutes')`
     - `now()`
   - `late(): ?string` returns `LaborCost::hoursForMinutes($this->lateMinutes())`, or `null` when the late minutes are 0.

4. **`AttendanceHistoryService::employeeSummary()`.** Add `late_minutes` (int) and `late` (string, e.g. "0.42") to the returned array:
   - Load the range's non-void attendance of that user with only `work_date`, `clock_in_at`, `clock_out_at` and `shift_windows`.
   - Group it by `work_date`, sum `Lateness::minutes()` per day, then convert with `LaborCost::hoursForMinutes()`.
   - Use the existing `cappedRange()`, so the work stays bounded.
   - Update the `@return` array shapes in `AttendanceHistoryService`, `Mine::totals()` and `Index::employeeSummary()`.

5. **New partial `resources/views/livewire/attendance/partials/day-late.blade.php`:**
   - **When late:** the hours in an amber `<x-status-badge color="amber">` ("0.42 h", `data-test="late-hours"`) through the shared partial `resources/views/livewire/attendance/partials/late-badge.blade.php`. A `title` and an `sr-only` text read "Late :minutes min (shift :shift)", using `AttendanceDay::shiftLabel()`.
   - **Same style everywhere:** day cells, phone cards ("Late 0.42 h") and Total rows all use `late-badge`; a Total of "0.00" is plain gray text (`text-zinc-400`), so amber only ever means late.
   - **Otherwise:** a dash (`text-zinc-400`).

6. **`day-cells.blade.php`:** include `day-late` as a new cell right after the Worked time cell (`align="end"`).

7. **Tables.** Add a `Late` column header (`align="end"`) right after `Worked time` in:
   - `daily-table.blade.php`
   - `employee-tab.blade.php`
   - `my-days-table.blade.php`

   In the same tables:
   - Fix every `colspan` in the Total rows and empty cells so the columns still line up.
   - In the phone cards, show "Late 0.42 h" next to the worked hours when late.

8. **Total rows:**
   - **My Attendance (`my-days-table`):** add a `$totalLate` parameter next to `$totalHours` and show it under the Late column (`data-test="range-total-late"`).
     - `mine.blade.php` passes `$this->totals['late']`.
     - The Dashboard passes `null` (no Total row, as today).
   - **By employee (`employee-tab`):** show `employeeSummary['late']` under Late on its Total row.
   - A total of 0 minutes shows "0.00 h".

9. **Rules for this ticket:**
   - On screen the column is "Late". Never "tardy", never "session" or "duty".
   - Late is display only: no column is stored, and `hours_worked`, `labor_cost` and running expenses do not change.
   - Admin corrections (T-12) change Late automatically, because it is computed from the current records.
   - Void attendance is never counted: `AttendanceDay` already receives non-void records only. Make the employee summary query exclude `void` as well.
   - The Clock In/Out page and the kiosk are not changed.

**Acceptance criteria**

- [ ] Shift 8:00 AM–12:00 PM and 1:00 PM–5:00 PM, grace 0. Clock In 8:15, Clock Out 12:00, Clock In 1:10, Clock Out 5:00 → Late shows **0.42 h** (25 minutes). Worked time shows 7.58 h and labor cost is unchanged from before this ticket.
- [ ] The same employee clocking in at 7:55 and 12:58 → Late shows a dash.
- [ ] Clock In 8:05 and working straight through to 5:00 PM without clocking out for lunch → Late **0.08 h** (5 minutes). The afternoon is not late.
- [ ] Skipping the morning and clocking in at 1:20 PM → Late **0.33 h** (20 minutes), not 4.33 h.
- [ ] One shift a day 8:00 AM–5:00 PM, Clock In 9:30 → Late **1.50 h**.
- [ ] Flexible employees and attendance on a rest day always show a dash.
- [ ] With the grace period set to 5 minutes:
  - 8:04 → dash
  - 8:05 → dash
  - 8:07 → **0.12 h** (7 minutes)
- [ ] An employee still Clocked In since 8:20 already shows **0.33 h** Late.
- [ ] Late appears, right after Worked time, on:
  - All Attendance › Daily attendance
  - All Attendance › By employee
  - My Attendance
  - the Dashboard's Today's Attendance and My Attendance
  - the phone cards of those tables
- [ ] The Total rows on My Attendance and By employee add up Late over the whole range, including the days on other pages.
- [ ] An Admin correction that moves the Clock In from 8:15 to 8:00 changes Late from 0.25 h to a dash.
- [ ] Late is the same amber badge in every table cell, phone card and Total row; a 0.00 h total is gray.
- [ ] System Settings shows "Late grace period" (0–60 minutes, default 0). Values outside that range are rejected, and only the Admin can change it.

**Tests**

Unit, `tests/Unit/LatenessTest.php`. Use a `#[DataProvider]` over these cases, all on work date 2026-10-21 and grace 0 unless stated. Windows are written as times on that date.

| Case | Shift windows | Attendance | Grace | Minutes |
| --- | --- | --- | --- | --- |
| Late both halves | 08:00–12:00, 13:00–17:00 | 08:15–12:00, 13:10–17:00 | 0 | 25 |
| On time | 08:00–12:00, 13:00–17:00 | 07:55–12:00, 12:58–17:00 | 0 | 0 |
| Exactly at start | 08:00–12:00 | 08:00–12:00 | 0 | 0 |
| Through lunch | 08:00–12:00, 13:00–17:00 | 08:05–17:00 | 0 | 5 |
| Morning skipped | 08:00–12:00, 13:00–17:00 | 13:20–17:00 | 0 | 20 |
| Back after a break | 08:00–12:00 | 08:00–10:00, 10:30–12:00 | 0 | 0 |
| One shift | 08:00–17:00 | 09:30–17:00 | 0 | 90 |
| Night shift | 22:00–06:00 (+1 day) | 22:45–06:00 | 0 | 45 |
| Seconds dropped | 08:00–12:00 | 08:15:59–12:00 | 0 | 15 |
| Still Clocked In (now 10:00) | 08:00–12:00 | 08:20–(open) | 0 | 20 |
| Inside grace | 08:00–12:00 | 08:04–12:00 | 5 | 0 |
| At grace | 08:00–12:00 | 08:05–12:00 | 5 | 0 |
| Over grace counts in full | 08:00–12:00 | 08:07–12:00 | 5 | 7 |
| Rest day | `[]` | 08:30–12:00 | 0 | 0 |
| Flexible | `null` | 09:00–12:00 | 0 | 0 |
| No attendance | 08:00–12:00 | none | 0 | 0 |

Unit, hours display through `LaborCost::hoursForMinutes()`:
- 25 → "0.42"
- 5 → "0.08"
- 20 → "0.33"
- 90 → "1.50"
- 7 → "0.12"
- 15 → "0.25"

Feature, `tests/Feature/Attendance/LateTest.php`. Use `$this->travelTo()`; give the users One shift or Two shifts with `UserShiftService` and clock in through `AttendanceService` so `shift_windows` is saved.
- **Daily attendance:** All Attendance › Daily attendance shows the `Late` header after `Worked time`, and "0.42 h" for the late-both-halves day.
- **By employee:** shows Late per day, and its Total row sums Late across two pages of days.
- **My Attendance:** a Worker sees their own Late and the `range-total-late` total.
- **Dashboard:** Today's Attendance (Admin) and the personal My Attendance (Worker) both show the Late column.
- **No late:** Flexible and rest-day attendance show a dash. Void attendance is not counted.
- **Corrections:** correcting the Clock In from 8:15 to 8:00 (`AttendanceCorrectionService`) changes Late from "0.25 h" to a dash.
- **Money unchanged:** `labor_cost` and `Project::laborTotal()` are the same as without this ticket (₱606.67 for the late-both-halves day at ₱80.00/hr: 455 counted minutes).
- **Grace period:** setting it to 5 through `SystemSettingsService` turns an 8:04 Clock In into a dash and leaves 8:07 at "0.12 h". `-1` and `61` fail validation.
- **Permissions:** the Late column follows the existing page rules, with no new routes or actions:
  - Admin and Staff see it on All Attendance.
  - A Worker gets 403 on All Attendance but sees their own Late on My Attendance.
  - Only the Admin can change `attendance_late_grace_minutes`: Staff and Workers get 403 on System Settings.

**Verify:**
- Run `php artisan test --filter=Late`.
- In the browser, give a user Two shifts a day 8:00–12:00 and 1:00–5:00. Clock in at the kiosk late, then open All Attendance, By employee, My Attendance and the Dashboard, at 375 px and at desktop width.
- Change the grace period in System Settings and reload.

## Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-21 – Block worker sign-in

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

#### Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-22 – Warehouseman role

**Goal:** an Admin can give a user the new Warehouseman role; a warehouseman signs in, clocks in and out, sees their own attendance, and records material purchases, and nothing else.

**Depends on:** T-21 (adds `app.sign-in`), T-15 (built), T-06 (built)

**Current implementation**

- `database/seeders/RolesAndPermissionsSeeder.php`: `ROLE_PERMISSIONS` has `admin`, `staff`, `worker`; `run()` does `Role::firstOrCreate(...)->syncPermissions(...)` for each key, so a new key creates the role on the next seed.
- `App\Models\User::ROLES = ['admin', 'staff', 'worker']` drives the role select on `/users/create` and `/users/{user}/edit` (`Users\Create`, `Users\Edit`, validation `Rule::in(User::ROLES)` in `Users\Concerns\UserFormRules`) and the role filter on `/users` (`Users\Index`). `User::roleLabel()` returns `ucfirst()` of the role name ("Warehouseman" without change).
- `resources/views/livewire/users/index.blade.php` colors role badges with `$roleColors = ['admin' => 'indigo', 'staff' => 'blue', 'worker' => 'amber']` (`<x-status-badge>` tones: green, amber, red, blue, indigo, zinc).
- `database/factories/UserFactory.php` has `admin()`, `staff()`, `worker()` states via `withRole()`.
- Menu and routes come from `App\Support\Navigation::items()` with `permission:` middleware; the warehouseman's permissions alone decide what they see:
  - Dashboard (`attendance.view-own`, personal view; overview needs `dashboard.overview`), Clock In/Out (`attendance.clock`), My Attendance (`attendance.view-own`), Material Entries (`material-entries.create`, plus `material-entries.create` / `.edit` routes).
- `App\Services\MaterialEntryService::canChange()`: Admin may change any entry; any other user with `material-entries.create` only their own entries created today (Asia/Manila). The project picker (`pickableProjects()`) and material picker in `MaterialEntries\Concerns\MaterialEntryForm` need only `material-entries.create`. The Edit page's History panel is behind `@can('audit.view')`, so it stays hidden.
- `App\Services\KioskService::verify()` requires `attendance.clock`, so the kiosk works for a warehouseman with no change.
- `App\Http\Middleware\AdminStaffIdleTimeout` applies the idle sign-out only to `hasAnyRole(['admin', 'staff'])`.
- T-20 (Roles & Permissions screen, **not built yet**) is planned to be built after this ticket and already includes a Warehouseman column; nothing for it here.

**Build**

- `RolesAndPermissionsSeeder::ROLE_PERMISSIONS['warehouseman'] = ['app.sign-in', 'attendance.clock', 'attendance.view-own', 'material-entries.create']`. No new permissions. (Not given: `materials.manage`, `expenses.view`, `attendance.view-all`, `reports.export` or any Admin permission.)
- `User::ROLES = ['admin', 'staff', 'worker', 'warehouseman']`.
- `users/index.blade.php`: add `'warehouseman' => 'green'` to `$roleColors` (desktop row and phone card both use it).
- `UserFactory::warehouseman()` state → `withRole('warehouseman')`.
- `AdminStaffIdleTimeout`: `hasAnyRole(['admin', 'staff', 'warehouseman'])`; update its docblock.
- `MaterialEntryService::canChange()`: docblock only, "Admin may change any entry; Staff and Warehouseman only their own entries made today (Philippine time)." No logic change.
- Update tests that list every role or every role's permissions (`RolesAndPermissionsTest` data provider and "creates the three roles" test → four roles; `NavigationTest` menu data provider; `RouteAuthorizationTest` data provider gains a warehouseman column).

**Acceptance criteria**

- [ ] After `php artisan db:seed --class=RolesAndPermissionsSeeder`, the `warehouseman` role exists with exactly `app.sign-in`, `attendance.clock`, `attendance.view-own`, `material-entries.create`.
- [ ] An Admin can pick "Warehouseman" when adding or editing a user; the Users list shows a green "Warehouseman" badge and can be filtered by Warehouseman.
- [ ] A warehouseman signs in and the sidebar shows only Dashboard, Clock In/Out, My Attendance and Material Entries; the top bar shows the Clock button.
- [ ] A warehouseman can record a purchase (e.g. hollow blocks, ₱ 30.00 × 100 → subtotal ₱ 3,000.00, markup ₱ 600.00, total ₱ 3,600.00) and edit or archive it the same day; they cannot edit another user's entry or their own entry from a past day.
- [ ] A warehouseman gets 403 on `/materials`, `/projects`, `/projects/{project}`, `/attendance`, `/users`, `/devices`, `/system-settings` and `/reports`.
- [ ] A warehouseman can Clock In / Clock Out on `/clock` and at `/kiosk`, and is signed out after the idle minutes in System Settings (30 by default).

**Tests**

- Unit: none new (material cost is already covered by `MaterialCost` tests; the hollow blocks case above reuses it).
- Feature `RolesAndPermissionsTest`: data provider row for `warehouseman` with exactly the four permissions; the database seeder creates four roles.
- Feature `tests/Feature/WarehousemanAccessTest.php` (data provider over URLs): warehouseman 200 on `/dashboard`, `/clock`, `/attendance/mine`, `/material-entries`, `/material-entries/create`; 403 on `/materials`, `/projects`, `/attendance`, `/users` (after password confirmation), `/devices`, `/system-settings`, `/reports`.
- Feature: `RouteAuthorizationTest` data provider extended so every menu URL has an expected status for admin, staff, worker (redirect to login per T-21) and warehouseman.
- Feature: a warehouseman saves a material entry through `Livewire::test(MaterialEntries\Create::class)` → stored subtotal `3000.00`, markup `600.00`, total `3600.00`, `entered_by` = the warehouseman.
- Feature: `MaterialEntryService::canChange()` — warehouseman true for own entry created today; false for another user's entry; false for own entry created yesterday (travel the clock).
- Feature: a warehouseman signs in on `/login` with the correct password and lands on the dashboard (has `app.sign-in`).
- Feature: Users — Admin creates a user with role `warehouseman` (validation accepts it); the Users list filter `role=warehouseman` shows only that user.
- Feature: `IdleTimeoutTest` — a warehouseman idle longer than `idle_logout_minutes` is signed out.
- Feature: the kiosk verifies a warehouseman and clocks them in.

**Verify:** run `php artisan db:seed --class=RolesAndPermissionsSeeder` and `php artisan test`. In the browser as Admin, create a Warehouseman user; sign in as them, check the menu, record a material purchase, edit it, open `/materials` (403), Clock In and Clock Out; check 375 px and desktop widths.

#### Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`

### T-23 – Kiosk: pick your name (sign-in optional)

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
