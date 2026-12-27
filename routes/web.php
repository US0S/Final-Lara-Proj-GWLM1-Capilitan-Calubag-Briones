<?php

use App\Http\Controllers\AccountSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffLogController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$roleView = static function (Request $request, string $page) {
    $isAdmin = $request->user()->isAdmin();

    return match ($page) {
        'dashboard' => $isAdmin ? view('admin.dashboard') : view('staff.dashboard'),
        'blotter' => $isAdmin ? view('admin.blotter') : view('staff.blotter'),
        'account-settings' => $isAdmin
            ? view('admin.account-settings')
            : view('staff.account-settings'),
        default => abort(404),
    };
};

Route::get('/', function (Request $request) {
    if (! $request->user()) {
        return redirect()->guest(route('login'));
    }

    return to_route('dashboard');
})->name('home');

Route::middleware('auth')->group(function () use ($roleView) {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/{current_team}/dashboard', DashboardController::class)
        ->middleware(['verified', EnsureTeamMembership::class])
        ->name('teams.dashboard');

    Route::resource('residents', ResidentController::class)->except(['destroy']);
    Route::delete('/residents/{resident}', [ResidentController::class, 'destroy'])
        ->middleware('admin')
        ->name('residents.destroy');

    Route::get('/blotter', fn (Request $request) => $roleView(
        $request,
        'blotter',
    ))->name('blotter.index');

    Route::get('/settings', [AccountSettingController::class, 'edit'])->name('settings.edit');
    Route::patch('/account-settings/profile', [AccountSettingController::class, 'updateProfile'])
        ->name('account-settings.profile.update');
    Route::put('/account-settings/password', [AccountSettingController::class, 'updatePassword'])
        ->name('account-settings.password.update');

    Route::middleware('admin')->group(function () {
        Route::resource('staff', StaffController::class)
            ->except(['show'])
            ->names('admin.staff');
    });

    Route::get('/reports', [ReportsController::class, 'index'])->name('admin.reports.index');
    Route::post('/reports/print', [ReportsController::class, 'print'])->name('admin.reports.print');

    Route::resource('logs', StaffLogController::class)
        ->except(['destroy'])
        ->names('admin.logs');
    Route::delete('/logs/{log}', [StaffLogController::class, 'destroy'])
        ->middleware('admin')
        ->name('admin.logs.destroy');

    Route::middleware('staff')->group(function () {
        Route::view('/households', 'staff.households')->name('households.index');
        Route::view('/certificate-requests', 'staff.certificate-requests')
            ->name('certificates.index');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
