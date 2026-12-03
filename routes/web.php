<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureTeamMembership;
<<<<<<< HEAD
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$roleView = static fn (Request $request, string $view) => view(
    ($request->user()->isAdmin() ? 'admin.' : 'staff.').$view,
);

Route::get('/', function (Request $request) {
    if (! $request->user()) {
        return redirect()->guest(route('login'));
    }

    return to_route('dashboard');
})->name('home');

Route::middleware('auth')->group(function () use ($roleView) {
    Route::get('/dashboard', fn (Request $request) => $roleView(
        $request,
        'dashboard',
    ))->name('dashboard');

    Route::get('/{current_team}/dashboard', DashboardController::class)
        ->middleware(['verified', EnsureTeamMembership::class])
        ->name('teams.dashboard');

    Route::get('/residents', fn (Request $request) => $roleView(
        $request,
        'resident',
    ))->name('residents.index');

    Route::get('/blotter', fn (Request $request) => $roleView(
        $request,
        'blotter',
    ))->name('blotter.index');

    Route::get('/settings', fn (Request $request) => $roleView(
        $request,
        'account-settings',
    ))->name('settings.edit');

    Route::middleware('admin')->group(function () {
        Route::view('/staff', 'admin.staff')->name('admin.staff.index');
        Route::view('/reports', 'admin.report')->name('admin.reports.index');
        Route::view('/logs', 'admin.log')->name('admin.logs.index');
    });

    Route::middleware('staff')->group(function () {
        Route::view('/households', 'staff.households')->name('households.index');
        Route::view('/certificate-requests', 'staff.certificate-requests')
            ->name('certificates.index');
    });

=======
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('home');

Route::get('/{current_team?}/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
