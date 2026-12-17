<?php

use App\Http\Controllers\AttendancePhotoController;
use App\Http\Controllers\ReportExportController;
use App\Livewire\Attendance;
use App\Livewire\Auth\ChangePassword;
use App\Livewire\MaterialEntries;
use App\Livewire\Materials;
use App\Livewire\Projects;
use App\Livewire\Users;
use App\Support\Navigation;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
})->name('home');

// Shared site kiosk (T-10.1): no login. Workers clock in/out with their username and password.
Route::livewire('kiosk', Attendance\Kiosk::class)->name('kiosk');

Route::livewire('password/change', ChangePassword::class)
    ->middleware('auth')
    ->name('password.change');

// Main menu pages. Pages not built yet show a placeholder; later tickets replace each one.
// URL, name, title and permission all come from App\Support\Navigation, the same list the menu uses.
Route::middleware(['auth', 'verified'])->group(function () {
    foreach (Navigation::items() as $item) {
        $route = isset($item['component'])
            ? Route::livewire($item['url'], $item['component'])
            : Route::view($item['url'], 'placeholder', ['title' => $item['label']]);

        $route->middleware([Navigation::middlewareFor($item['route']), ...($item['middleware'] ?? [])])
            ->name($item['route']);
    }

    // Clock in/out photos (T-10.2): private files, Admin and Staff only.
    Route::get('attendance/{attendance}/photo/{type}', AttendancePhotoController::class)
        ->whereIn('type', ['in', 'out'])
        ->middleware('permission:attendance.view-all')
        ->name('attendance.photo');

    // Projects masterfile (T-07). Add/edit are Admin only; "create" is registered before {project}.
    Route::middleware('permission:projects.manage')->group(function () {
        Route::livewire('projects/create', Projects\Create::class)->name('projects.create');
        Route::livewire('projects/{project}/edit', Projects\Edit::class)->name('projects.edit');
    });

    // Project page (T-16): running expenses and breakdowns, Admin and Staff.
    Route::livewire('projects/{project}', Projects\Show::class)
        ->middleware('permission:expenses.view')
        ->name('projects.show');

    // Materials masterfile (T-08): add and edit screens, same protection as the list.
    Route::middleware(Navigation::middlewareFor('materials.index'))->group(function () {
        Route::livewire('materials/create', Materials\Create::class)->name('materials.create');
        Route::livewire('materials/{material}/edit', Materials\Edit::class)->name('materials.edit');
    });

    // Material entries (T-15): record and edit purchases, same protection as the list.
    // Who may change a given entry (Admin any, Staff own entries made today) is checked by the component.
    Route::middleware(Navigation::middlewareFor('material-entries.index'))->group(function () {
        Route::livewire('material-entries/create', MaterialEntries\Create::class)->name('material-entries.create');
        Route::livewire('material-entries/{materialEntry}/edit', MaterialEntries\Edit::class)->name('material-entries.edit');
    });

    // Report downloads (T-18): Excel or PDF, same protection as /reports.
    Route::middleware(Navigation::middlewareFor('reports.index'))->group(function () {
        Route::get('reports/attendance/{format}', [ReportExportController::class, 'attendance'])
            ->whereIn('format', ['xlsx', 'pdf'])
            ->name('reports.attendance');
        Route::get('reports/project-expenses/{format}', [ReportExportController::class, 'projectExpenses'])
            ->whereIn('format', ['xlsx', 'pdf'])
            ->name('reports.project-expenses');
    });

    // Users masterfile (T-06): add and edit screens, same protection as the list.
    Route::middleware([Navigation::middlewareFor('users.index'), 'password.confirm'])->group(function () {
        Route::livewire('users/create', Users\Create::class)->name('users.create');
        Route::livewire('users/{user}/edit', Users\Edit::class)->name('users.edit');
    });
});

require __DIR__.'/settings.php';
