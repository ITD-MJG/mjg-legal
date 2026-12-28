<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LegacyRedirectController;
use App\Livewire\Auth\Login;
use App\Livewire\Companies\Create as CompanyCreate;
use App\Livewire\Companies\Edit as CompanyEdit;
use App\Livewire\Companies\Index as CompanyIndex;
use App\Livewire\Companies\Show as CompanyShow;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Departments\Create as DepartmentCreate;
use App\Livewire\Departments\Edit as DepartmentEdit;
use App\Livewire\Departments\Index as DepartmentIndex;
use App\Livewire\Documents\Create as DocumentCreate;
use App\Livewire\Documents\Detail as DocumentDetail;
use App\Livewire\Documents\Edit as DocumentEdit;
use App\Livewire\Documents\Index as DocumentsIndex;
use App\Livewire\Documents\Types\Create as DocumentTypeCreate;
use App\Livewire\Documents\Types\Edit as DocumentTypeEdit;
use App\Livewire\Documents\Types\Index as DocumentTypeIndex;
use App\Livewire\Drafting\Create as DraftingCreate;
use App\Livewire\Drafting\Index as DraftingIndex;
use App\Livewire\Feedback\Create as FeedbackCreate;
use App\Livewire\Notifications\All as NotificationsAll;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\Settings\AuditLog\Index as SettingsAuditLogIndex;
use App\Livewire\Settings\AuditLog\Show as SettingsAuditLogShow;
use App\Livewire\Settings\Permissions\Create as SettingsPermissionCreate;
use App\Livewire\Settings\Permissions\Edit as SettingsPermissionEdit;
use App\Livewire\Settings\Permissions\Index as SettingsPermissionIndex;
use App\Livewire\Settings\Permissions\Show as SettingsPermissionShow;
use App\Livewire\Settings\Roles\Create as SettingsRoleCreate;
use App\Livewire\Settings\Roles\Edit as SettingsRoleEdit;
use App\Livewire\Settings\Roles\Index as SettingsRoleIndex;
use App\Livewire\Settings\Roles\Show as SettingsRoleShow;
use App\Livewire\Settings\Users\Edit as SettingsUserEdit;
use App\Livewire\Settings\Users\Index as SettingsUserIndex;
use App\Livewire\Settings\Users\Show as SettingsUserShow;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/', [LegacyRedirectController::class, 'root'])->name('home');

Route::get('/login', Login::class)->name('login');
Route::match(['get', 'post'], '/register', [AuthController::class, 'register'])->name('register');
Route::get('/register-pending', [AuthController::class, 'registerPending'])->name('register.pending');
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/profile', [AuthController::class, 'updateProfile'])->middleware('auth')->name('profile.update');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardIndex::class)->name('dashboard.index');

    Route::get('/drafting', DraftingIndex::class)->name('drafting.index');
    Route::get('/drafting/create', DraftingCreate::class)->name('drafting.create');

    Route::get('/documents', DocumentsIndex::class)->name('documents.index');
    Route::get('/documents/create', DocumentCreate::class)->name('documents.create');
    Route::get('/documents/types', DocumentTypeIndex::class)->name('documents.types.index');
    Route::get('/documents/types/create', DocumentTypeCreate::class)->name('documents.types.create');
    Route::get('/documents/types/{documentType}/edit', DocumentTypeEdit::class)->name('documents.types.edit');
    Route::get('/documents/{document}/edit', DocumentEdit::class)->name('documents.edit');
    Route::get('/documents/{document}', DocumentDetail::class)->name('documents.show');

    Route::get('/companies', CompanyIndex::class)->name('companies.index');
    Route::get('/companies/create', CompanyCreate::class)->name('companies.create');
    Route::get('/companies/{company}/edit', CompanyEdit::class)->name('companies.edit');
    Route::get('/companies/{company}', CompanyShow::class)->name('companies.show');

    Route::get('/departments', DepartmentIndex::class)->name('departments.index');
    Route::get('/departments/create', DepartmentCreate::class)->name('departments.create');
    Route::get('/departments/{department}/edit', DepartmentEdit::class)->name('departments.edit');

    Route::get('/import', [ImportController::class, 'index'])->name('import.index');

    Route::get('/export', [ExportController::class, 'index'])->name('export.index');

    Route::get('/notifications', NotificationsIndex::class)->name('notifications.index');
    Route::get('/notifications/all', NotificationsAll::class)->name('notifications.all');


    Route::get('/feedback', FeedbackCreate::class)->name('feedback.create');

    Route::redirect('/user-approvals', '/settings/users');

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/audit-log', SettingsAuditLogIndex::class)->name('audit-log.index');
        Route::get('/audit-log/{activity}', SettingsAuditLogShow::class)->whereNumber('activity')->name('audit-log.show');

        Route::get('/users', SettingsUserIndex::class)->name('users.index');
        Route::get('/users/{user}', SettingsUserShow::class)->name('users.show');
        Route::get('/users/{user}/edit', SettingsUserEdit::class)->name('users.edit');

        Route::get('/roles', SettingsRoleIndex::class)->name('roles.index');
        Route::get('/roles/create', SettingsRoleCreate::class)->name('roles.create');
        Route::get('/roles/{role}', SettingsRoleShow::class)->name('roles.show');
        Route::get('/roles/{role}/edit', SettingsRoleEdit::class)->name('roles.edit');

        Route::get('/permissions', SettingsPermissionIndex::class)->name('permissions.index');
        Route::get('/permissions/create', SettingsPermissionCreate::class)->name('permissions.create');
        Route::get('/permissions/{permission}', SettingsPermissionShow::class)->name('permissions.show');
        Route::get('/permissions/{permission}/edit', SettingsPermissionEdit::class)->name('permissions.edit');
    });
});

Route::match(['get', 'post'], '/cron_notify.php', [CronController::class, 'notify'])->name('cron.legacy');
Route::match(['get', 'post'], '/cron-notify', [CronController::class, 'notify'])->name('cron.notify');
