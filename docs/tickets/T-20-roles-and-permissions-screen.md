# T-20 – Roles and permissions screen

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

## Definition of done

- [ ] All acceptance criteria met
- [ ] All listed tests written and passing; full suite passes with `php artisan test`
- [ ] Screens work at phone width (375 px) and desktop width
- [ ] No errors in the browser console or `storage/logs/laravel.log`
- [ ] Code formatted with `./vendor/bin/pint`
