# T-22 – Warehouseman role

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

## Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`
