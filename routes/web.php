<?php

use App\Http\Controllers\AgreementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SmtpSettingsController;
use App\Http\Controllers\UserApprovalsController;
use App\Http\Controllers\UserController;
use App\Livewire\Auth\Login;
use App\Livewire\Documents\Types\Create as DocumentTypeCreate;
use App\Livewire\Documents\Types\Edit as DocumentTypeEdit;
use App\Livewire\Documents\Types\Index as DocumentTypeIndex;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/', [LegacyRedirectController::class, 'root'])->name('home');

Route::get('/login', Login::class)->name('login');
Route::match(['get', 'post'], '/register', [AuthController::class, 'register'])->name('register');
Route::get('/register-pending', [AuthController::class, 'registerPending'])->name('register.pending');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change');

Route::redirect('/dashboard', '/agreements')->name('dashboard.index');

Route::get('/agreements', [AgreementController::class, 'index'])->name('agreements.index');
Route::post('/agreements', [AgreementController::class, 'store'])->name('agreements.store');
Route::get('/create', [AgreementController::class, 'create'])->name('agreements.create');
Route::post('/create', [AgreementController::class, 'store']);
Route::get('/edit/{id?}', [AgreementController::class, 'edit'])->name('agreements.edit');
Route::match(['post', 'patch', 'put'], '/edit/{agreement}', [AgreementController::class, 'update']);
Route::patch('/agreements/{agreement}', [AgreementController::class, 'update'])->name('agreements.update');
Route::put('/agreements/{agreement}', [AgreementController::class, 'update']);
Route::get('/detail/{id?}', [AgreementController::class, 'show'])->name('agreements.detail');
Route::post('/detail/{agreement}/upload', [AgreementController::class, 'storeFile'])->name('agreements.upload');
Route::delete('/agreements/{agreement}', [AgreementController::class, 'destroy'])->name('agreements.destroy');
Route::post('/agreements/bulk-delete', [AgreementController::class, 'bulkDelete'])->name('agreements.bulk-delete');
Route::post('/agreements/{agreement}/status', [AgreementController::class, 'updateStatus'])->name('agreements.status.update');
Route::post('/agreements/{agreement}/notes', [AgreementController::class, 'storeNote'])->name('agreements.notes.store');
Route::post('/agreements/{agreement}/drafting-dates', [AgreementController::class, 'updateDraftingDates'])->name('agreements.drafting-dates.update');
Route::post('/agreements/{agreement}/document-number', [AgreementController::class, 'fillDocumentNumber'])->name('agreements.document-number.update');
Route::post('/agreements/{agreement}/file', [AgreementController::class, 'storeFile'])->name('agreements.file.store');
Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
Route::get('/companies/create', [CompanyController::class, 'create'])->name('companies.create');
Route::post('/companies/create', [CompanyController::class, 'store'])->name('companies.store.resource');
Route::get('/companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
Route::patch('/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
Route::put('/companies/{company}', [CompanyController::class, 'update']);
Route::delete('/companies/{company}', [CompanyController::class, 'destroy'])->name('companies.destroy');
Route::get('/companies/{company}', [CompanyController::class, 'show'])->name('companies.show');

Route::post('/departments', [AgreementController::class, 'storeDepartment'])->name('departments.store');
Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
Route::post('/departments/create', [DepartmentController::class, 'store'])->name('departments.store.resource');
Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
Route::patch('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
Route::put('/departments/{department}', [DepartmentController::class, 'update']);
Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

Route::get('/documents', [AgreementController::class, 'index'])->name('documents.index');
Route::get('/documents/create', [AgreementController::class, 'create'])->name('documents.create');
Route::post('/documents', [AgreementController::class, 'store'])->name('documents.store');
Route::get('/documents/types', DocumentTypeIndex::class)->name('documents.types.index');
Route::get('/documents/types/create', DocumentTypeCreate::class)->name('documents.types.create');
Route::get('/documents/types/{documentType}/edit', DocumentTypeEdit::class)->name('documents.types.edit');
Route::get('/documents/{id}/edit', [AgreementController::class, 'edit'])->name('documents.edit');
Route::patch('/documents/{agreement}', [AgreementController::class, 'update'])->name('documents.update');
Route::put('/documents/{agreement}', [AgreementController::class, 'update']);
Route::delete('/documents/{agreement}', [AgreementController::class, 'destroy'])->name('documents.destroy');
Route::get('/documents/{id}', [AgreementController::class, 'show'])->name('documents.show');

Route::match(['get', 'post'], '/import', [ImportController::class, 'index'])->name('import.index');
Route::post('/import/preview', [ImportController::class, 'preview'])->name('import.preview');
Route::post('/import/confirm', [ImportController::class, 'confirm'])->name('import.confirm');
Route::post('/import/clear-preview', [ImportController::class, 'clearPreview'])->name('import.clear');

Route::match(['get', 'post'], '/export', [ExportController::class, 'index'])->name('export.index');

Route::match(['get', 'post'], '/notifications', [NotificationsController::class, 'index'])->name('notifications.index');
Route::post('/notifications/recipients', [NotificationsController::class, 'addRecipient'])->name('notifications.recipients');
Route::post('/notifications/recipients/{recipientId}/toggle', [NotificationsController::class, 'toggleRecipient'])->name('notifications.recipients.toggle');
Route::post('/notifications/recipients/{recipientId}/delete', [NotificationsController::class, 'deleteRecipient'])->name('notifications.recipients.delete');
Route::post('/notifications/run-now', [NotificationsController::class, 'runNow'])->name('notifications.run-now');
Route::post('/notifications/clear-logs', [NotificationsController::class, 'clearLogs'])->name('notifications.clear-logs');

Route::match(['get', 'post'], '/smtp-settings', [SmtpSettingsController::class, 'index'])->name('smtp.settings');
Route::post('/smtp-settings/save', [SmtpSettingsController::class, 'save'])->name('smtp.save');
Route::post('/smtp-settings/test', [SmtpSettingsController::class, 'test'])->name('smtp.test');

Route::match(['get', 'post'], '/user-approvals', [UserApprovalsController::class, 'index'])->name('user.approvals');
Route::post('/user-approvals/create-account', [UserApprovalsController::class, 'createAccount'])->name('user.approvals.create');
Route::post('/user-approvals/{userId}/approve', [UserApprovalsController::class, 'approve'])->name('user.approvals.approve');
Route::post('/user-approvals/{userId}/reject', [UserApprovalsController::class, 'reject'])->name('user.approvals.reject');
Route::post('/user-approvals/{userId}/delete', [UserApprovalsController::class, 'delete'])->name('user.approvals.delete');
Route::post('/user-approvals/{userId}/role', [UserApprovalsController::class, 'setRole'])->name('user.approvals.role');
Route::post('/user-approvals/{userId}/departments', [UserApprovalsController::class, 'updateDepartments'])->name('user.approvals.departments');

Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{role}', [RoleController::class, 'show'])->name('roles.show');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::patch('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::put('/roles/{role}', [RoleController::class, 'update']);
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
    Route::get('/permissions/create', [PermissionController::class, 'create'])->name('permissions.create');
    Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');
    Route::get('/permissions/{permission}', [PermissionController::class, 'show'])->name('permissions.show');
    Route::get('/permissions/{permission}/edit', [PermissionController::class, 'edit'])->name('permissions.edit');
    Route::patch('/permissions/{permission}', [PermissionController::class, 'update'])->name('permissions.update');
    Route::put('/permissions/{permission}', [PermissionController::class, 'update']);
    Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');
});

Route::match(['get', 'post'], '/cron_notify.php', [CronController::class, 'notify'])->name('cron.legacy');
Route::match(['get', 'post'], '/cron-notify', [CronController::class, 'notify'])->name('cron.notify');
