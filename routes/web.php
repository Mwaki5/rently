<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\Admin\AccountController as AdminAccountController;
use App\Http\Controllers\Admin\AccountStatusController;
use App\Http\Controllers\Admin\ApprovalController as AdminApprovalController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeaseController;
use App\Http\Controllers\MaintenanceRequestController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UnitTypeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware(['auth', 'verified', 'role:owner', 'account.active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('properties/pdf', [PropertyController::class, 'report'])->name('properties.report');
    Route::resource('properties', PropertyController::class);

    Route::get('units', [UnitController::class, 'index'])->name('units.index');
    Route::get('units/pdf', [UnitController::class, 'report'])->name('units.report');
    Route::post('units', [UnitController::class, 'storeFromIndex'])->name('units.store');

    Route::resource('properties.units', UnitController::class)
        ->scoped()
        ->except(['index', 'show']);

    Route::get('unit-types', [UnitTypeController::class, 'index'])->name('unit-types.index');
    Route::get('unit-types/pdf', [UnitTypeController::class, 'report'])->name('unit-types.report');
    Route::post('unit-types', [UnitTypeController::class, 'store'])->name('unit-types.store');
    Route::patch('unit-types/{unitType}', [UnitTypeController::class, 'update'])->name('unit-types.update');
    Route::delete('unit-types/{unitType}', [UnitTypeController::class, 'destroy'])->name('unit-types.destroy');

    Route::get('tenants/pdf', [TenantController::class, 'report'])->name('tenants.report');
    Route::resource('tenants', TenantController::class);
    Route::patch('tenants/{tenant}/end', [TenantController::class, 'end'])->name('tenants.end');

    Route::get('maintenance-requests', [MaintenanceRequestController::class, 'index'])->name('maintenance-requests.index');
    Route::get('maintenance-requests/create', [MaintenanceRequestController::class, 'create'])->name('maintenance-requests.create');
    Route::post('maintenance-requests', [MaintenanceRequestController::class, 'store'])->name('maintenance-requests.store');
    Route::get('maintenance-requests/{maintenanceRequest}/edit', [MaintenanceRequestController::class, 'edit'])->name('maintenance-requests.edit');
    Route::patch('maintenance-requests/{maintenanceRequest}', [MaintenanceRequestController::class, 'update'])->name('maintenance-requests.update');
    Route::delete('maintenance-requests/{maintenanceRequest}', [MaintenanceRequestController::class, 'destroy'])->name('maintenance-requests.destroy');
    Route::get('maintenance-requests/{maintenanceRequest}/attachment', [MaintenanceRequestController::class, 'attachment'])->name('maintenance-requests.attachment');

    Route::get('leases', [LeaseController::class, 'index'])->name('leases.index');
    Route::get('leases/pdf', [LeaseController::class, 'report'])->name('leases.report');
    Route::get('leases/{lease}', [LeaseController::class, 'show'])->name('leases.show');
    Route::get('leases/{lease}/agreement', [LeaseController::class, 'agreement'])->name('leases.agreement');
    Route::patch('leases/{lease}', [LeaseController::class, 'update'])->name('leases.update');
    Route::patch('leases/{lease}/end', [LeaseController::class, 'end'])->name('leases.end');
    Route::post('leases/{lease}/rent-invoices', [LeaseController::class, 'storeRentInvoice'])->name('leases.rent-invoices.store');
    Route::patch('leases/{lease}/refund', [LeaseController::class, 'refund'])->name('leases.refund');

    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/pdf', [InvoiceController::class, 'report'])->name('invoices.report');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::patch('invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');
    Route::post('invoices/{invoice}/payments', [InvoiceController::class, 'storePayment'])->name('invoices.payments.store');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/pdf', [PaymentController::class, 'report'])->name('payments.report');
    Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::patch('payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');

    Route::get('account-settings', [AccountSettingsController::class, 'edit'])->name('account.settings.edit');
    Route::patch('account-settings', [AccountSettingsController::class, 'update'])->name('account.settings.update');
});

Route::middleware(['auth', 'verified', 'role:super_admin', 'not-impersonating'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('approvals', [AdminApprovalController::class, 'index'])->name('approvals.index');

        Route::get('accounts', [AdminAccountController::class, 'index'])->name('accounts.index');
        Route::get('accounts/{account}', [AdminAccountController::class, 'show'])->name('accounts.show');
        Route::patch('accounts/{account}/approve', [AccountStatusController::class, 'approve'])->name('accounts.approve');
        Route::patch('accounts/{account}/suspend', [AccountStatusController::class, 'suspend'])->name('accounts.suspend');
        Route::patch('accounts/{account}/reactivate', [AccountStatusController::class, 'reactivate'])->name('accounts.reactivate');

        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('users/{user}/impersonate', [ImpersonationController::class, 'store'])->name('users.impersonate');

        Route::get('audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('impersonations', [ImpersonationController::class, 'index'])->name('impersonations.index');
    });

Route::middleware('auth')->delete('impersonation', [ImpersonationController::class, 'destroy'])->name('impersonation.destroy');

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
