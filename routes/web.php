<?php

use App\Http\Controllers\AccountSettingController;
use App\Http\Controllers\BlotterController;
use App\Http\Controllers\CertificateRequestController;
use App\Http\Controllers\CertificateTemplateController;
use App\Http\Controllers\CertificateTypeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HouseholdController;
use App\Http\Controllers\IssuedCertificateController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffLogController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (! $request->user()) {
        return redirect()->guest(route('login'));
    }

    return to_route('dashboard');
})->name('home');

Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/{current_team}/dashboard', DashboardController::class)
        ->middleware(['verified', EnsureTeamMembership::class])
        ->name('teams.dashboard');

    // Resident Management
    Route::resource('residents', ResidentController::class)
        ->except(['destroy']);

    Route::delete('/residents/{resident}', [
        ResidentController::class,
        'destroy',
    ])->middleware('admin')
        ->name('residents.destroy');

    // Blotter Management - Admin and Staff
    Route::resource('blotter', BlotterController::class)
        ->parameters([
            'blotter' => 'blotterRecord',
        ])
        ->except(['destroy']);

    // Blotter deletion - Admin only
    Route::delete('/blotter/{blotterRecord}', [
        BlotterController::class,
        'destroy',
    ])->middleware('admin')
        ->name('blotter.destroy');

    // Account Settings
    Route::get('/settings', [AccountSettingController::class, 'edit'])
        ->name('settings.edit');
    Route::patch('/account-settings/profile', [
        AccountSettingController::class,
        'updateProfile',
    ])->name('account-settings.profile.update');
    Route::put('/account-settings/password', [
        AccountSettingController::class,
        'updatePassword',
    ])->name('account-settings.password.update');

    // Administrator-only management
    Route::middleware('admin')->group(function () {

        Route::resource('staff', StaffController::class)
            ->except(['show'])
            ->names('admin.staff');

        Route::resource('logs', StaffLogController::class)
            ->only(['index', 'show'])
            ->names('admin.logs')
            ->whereNumber('log');
    });

    // Reports - Admin and Staff
    Route::get('/reports', [ReportsController::class, 'index'])
        ->name('admin.reports.index');
    Route::post('/reports/print', [ReportsController::class, 'print'])
        ->name('admin.reports.print');

    // Household Management
    Route::resource('households', HouseholdController::class)
        ->except(['destroy']);

    Route::delete('/households/{household}', [
        HouseholdController::class,
        'destroy',
    ])->middleware('admin')
        ->name('households.destroy');

    // Certificate Types - Admin and Staff can view
    Route::get('/certificate-types', [
        CertificateTypeController::class,
        'index',
    ])->name('certificate-types.index');

    // Certificate Types - Admin-only management
    Route::middleware('admin')->group(function () {

        Route::get('/certificate-types/create', [
            CertificateTypeController::class,
            'create',
        ])->name('certificate-types.create');

        Route::post('/certificate-types', [
            CertificateTypeController::class,
            'store',
        ])->name('certificate-types.store');

        Route::get('/certificate-types/{certificate_type}/edit', [
            CertificateTypeController::class,
            'edit',
        ])->name('certificate-types.edit');

        Route::put('/certificate-types/{certificate_type}', [
            CertificateTypeController::class,
            'update',
        ])->name('certificate-types.update');

        Route::delete('/certificate-types/{certificate_type}', [
            CertificateTypeController::class,
            'destroy',
        ])->name('certificate-types.destroy');
    });

    // Certificate Template Management - Admin only
    Route::middleware('admin')
        ->prefix('certificate-templates')
        ->name('certificate-templates.')
        ->group(function () {

            Route::get('/', [
                CertificateTemplateController::class,
                'index',
            ])->name('index');

            Route::get('/{certificate_type}/edit', [
                CertificateTemplateController::class,
                'edit',
            ])->name('edit');

            Route::put('/{certificate_type}/draft', [
                CertificateTemplateController::class,
                'saveDraft',
            ])->name('save-draft');

            Route::delete('/{certificate_type}/draft', [
                CertificateTemplateController::class,
                'discardDraft',
            ])->name('discard-draft');

            Route::post('/{certificate_type}/publish', [
                CertificateTemplateController::class,
                'publish',
            ])->name('publish');

            Route::get('/{certificate_type}/preview', [
                CertificateTemplateController::class,
                'preview',
            ])->name('preview');

            Route::get('/{certificate_type}/history', [
                CertificateTemplateController::class,
                'history',
            ])->name('history');

            Route::get('/{certificate_type}/history/{version}/preview', [
                CertificateTemplateController::class,
                'previewVersion',
            ])->whereNumber('version')
                ->name('preview-version');

            Route::post('/{certificate_type}/history/{version}/duplicate', [
                CertificateTemplateController::class,
                'duplicateVersion',
            ])->whereNumber('version')
                ->name('duplicate-version');

            Route::get('/{certificate_type}/history/{version}', [
                CertificateTemplateController::class,
                'showVersion',
            ])->whereNumber('version')
                ->name('show-version');
        });

    // Certificate Requests - Admin and Staff
    Route::resource(
        'certificate-requests',
        CertificateRequestController::class
    )->names('certificates')
        ->except(['destroy']);

    // Certificate Request deletion - Admin only
    Route::delete('/certificate-requests/{certificate_request}', [
        CertificateRequestController::class,
        'destroy',
    ])->middleware('admin')
        ->name('certificates.destroy');

    // Certificate Payments - Admin and Staff
    Route::get(
        '/certificate-requests/{certificate_request}/payment',
        [PaymentController::class, 'create']
    )->name('certificates.payment.create');

    Route::post(
        '/certificate-requests/{certificate_request}/payment',
        [PaymentController::class, 'store']
    )->name('certificates.payment.store');

    // Certificate Preview
    Route::get(
        '/certificate-requests/{certificate_request}/preview',
        [IssuedCertificateController::class, 'preview']
    )->name('certificates.preview');

    // Official Certificate Issuance
    Route::post(
        '/certificate-requests/{certificate_request}/issue',
        [IssuedCertificateController::class, 'issue']
    )->name('certificates.issue');

    // Issued Certificate Registry
    Route::get(
        '/issued-certificates',
        [IssuedCertificateController::class, 'index']
    )->name('certificates.issued.index');

    // Download Previously Issued Certificate PDF
    Route::get(
        '/issued-certificates/{issued_certificate}/download',
        [IssuedCertificateController::class, 'download']
    )->name('certificates.issued.download');

    // Profile
    Route::get('/profile', [
        ProfileController::class,
        'edit',
    ])->name('profile.edit');

    Route::patch('/profile', [
        ProfileController::class,
        'update',
    ])->name('profile.update');

    Route::delete('/profile', [
        ProfileController::class,
        'destroy',
    ])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
