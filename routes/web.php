<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\CannedResponseController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientTicketController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FormFieldController;
use App\Http\Controllers\KbController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\ClientOnly;
use App\Http\Middleware\StaffOnly;
use Illuminate\Support\Facades\Route;

// ----- Entry point: sends each person to the right place (guests go to sign in) -----
Route::get('/', [PortalController::class, 'index'])->name('portal');

// ----- Language: English or Bahasa Indonesia, remembered for this browser session -----
Route::get('/language/{locale}', function (\Illuminate\Http\Request $request, string $locale) {
    abort_unless(in_array($locale, \App\Http\Middleware\SetLocale::LOCALES, true), 404);
    $request->session()->put('locale', $locale);

    return back();
})->name('language.switch');

// ----- Sign in. There is no self-registration: staff create client accounts. -----
// ----- Knowledgebase: published articles are readable without signing in (drafts stay staff-only) -----
Route::get('/kb', [KbController::class, 'index'])->name('kb.index');
Route::get('/kb/attachments/{attachment}', [KbController::class, 'download'])->name('kb.attachments.download');
Route::get('/kb/{article}', [KbController::class, 'show'])->whereNumber('article')->name('kb.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,15');
});

// ----- Any signed-in person -----
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');

    // ----- Knowledgebase: everyone signed in reads it; staff manage it below -----

    // ----- Clients: their own tickets -----
    Route::middleware(ClientOnly::class)->prefix('my/tickets')->name('my.tickets.')->group(function () {
        Route::get('/', [ClientTicketController::class, 'index'])->name('index');
        Route::get('/create', [ClientTicketController::class, 'create'])->name('create');
        Route::post('/', [ClientTicketController::class, 'store'])->name('store');
        Route::get('/{ticket}', [ClientTicketController::class, 'show'])->name('show');
        Route::post('/{ticket}/reply', [ClientTicketController::class, 'reply'])->name('reply');
        Route::post('/{ticket}/rate', [ClientTicketController::class, 'rate'])->name('rate');
    });

    // ----- Staff: agents and admins -----
    Route::middleware(StaffOnly::class)->group(function () {
        // Knowledgebase management (these addresses come before /kb/{article} on purpose)
        Route::get('/kb/articles/create', [KbController::class, 'create'])->name('kb.create');
        Route::post('/kb/articles', [KbController::class, 'store'])->name('kb.store');
        Route::get('/kb/categories', [KbController::class, 'categoriesIndex'])->name('kb.categories.index');
        Route::get('/kb/categories/create', [KbController::class, 'categoriesCreate'])->name('kb.categories.create');
        Route::post('/kb/categories', [KbController::class, 'storeCategory'])->name('kb.categories.store');
        Route::put('/kb/categories/{category}', [KbController::class, 'updateCategory'])->name('kb.categories.update');
        Route::delete('/kb/categories/{category}', [KbController::class, 'destroyCategory'])->name('kb.categories.destroy');
        Route::get('/kb/{article}/edit', [KbController::class, 'edit'])->whereNumber('article')->name('kb.edit');
        Route::put('/kb/{article}', [KbController::class, 'update'])->whereNumber('article')->name('kb.update');
        Route::delete('/kb/{article}', [KbController::class, 'destroy'])->whereNumber('article')->name('kb.destroy');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/export', [TicketController::class, 'export'])->name('tickets.export');
        Route::post('/tickets/export', [TicketController::class, 'export']);
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
        Route::post('/tickets/{ticket}/entries', [TicketController::class, 'reply'])->whereNumber('ticket')->name('tickets.reply');
        Route::patch('/tickets/{ticket}', [TicketController::class, 'update'])->whereNumber('ticket')->name('tickets.update');
        Route::post('/tickets/{ticket}/decline', [TicketController::class, 'decline'])->whereNumber('ticket')->name('tickets.decline');
        Route::post('/tickets/{ticket}/merge', [TicketController::class, 'merge'])->whereNumber('ticket')->name('tickets.merge');

        // Canned replies: a shared library of saved answers
        Route::get('/canned', [CannedResponseController::class, 'index'])->name('canned.index');
        Route::get('/canned/create', [CannedResponseController::class, 'create'])->name('canned.create');
        Route::post('/canned', [CannedResponseController::class, 'store'])->name('canned.store');
        Route::put('/canned/{canned}', [CannedResponseController::class, 'update'])->name('canned.update');
        Route::delete('/canned/{canned}', [CannedResponseController::class, 'destroy'])->name('canned.destroy');

        // Organizations (companies or offices)
        Route::get('/organizations', [OrganizationController::class, 'index'])->name('organizations.index');
        Route::post('/organizations', [OrganizationController::class, 'store'])->name('organizations.store');
        Route::get('/organizations/create', [OrganizationController::class, 'create'])->name('organizations.create');
        Route::get('/organizations/{organization}', [OrganizationController::class, 'show'])->whereNumber('organization')->name('organizations.show');
        Route::put('/organizations/{organization}', [OrganizationController::class, 'update'])->name('organizations.update');
        Route::delete('/organizations/{organization}', [OrganizationController::class, 'destroy'])->name('organizations.destroy');

        // Staff create and manage client accounts.
        Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
        Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
        Route::put('/clients/{user}/password', [ClientController::class, 'updatePassword'])->name('clients.password');
        Route::put('/clients/{user}/organization', [ClientController::class, 'updateOrganization'])->name('clients.organization');
    });


    // ----- Admin only -----
    Route::middleware(AdminOnly::class)->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}/departments', [UserController::class, 'updateDepartments'])->name('users.departments');
        Route::put('/users/{user}/organization', [UserController::class, 'updateOrganization'])->name('users.organization');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('/settings/departments', [SettingsController::class, 'departmentsIndex'])->name('settings.departments.index');
        Route::get('/settings/topics', [SettingsController::class, 'topicsIndex'])->name('settings.topics.index');
        Route::get('/settings/sla', [SettingsController::class, 'slaIndex'])->name('settings.sla.index');
        Route::get('/settings/sla/create', [SettingsController::class, 'slaCreate'])->name('settings.sla.create');
        Route::get('/settings/hours', [SettingsController::class, 'hoursIndex'])->name('settings.hours.index');
        Route::post('/settings/sla', [SettingsController::class, 'storeSla'])->name('settings.sla.store');
        Route::put('/settings/sla/{plan}/hours', [SettingsController::class, 'toggleSlaHours'])->name('settings.sla.toggle');
        Route::put('/settings/hours', [SettingsController::class, 'updateHours'])->name('settings.hours.update');
        Route::post('/settings/holidays', [SettingsController::class, 'storeHoliday'])->name('settings.holidays.store');
        Route::delete('/settings/holidays/{holiday}', [SettingsController::class, 'destroyHoliday'])->name('settings.holidays.destroy');
        Route::put('/settings/sla/{plan}/default', [SettingsController::class, 'defaultSla'])->name('settings.sla.default');
        Route::delete('/settings/sla/{plan}', [SettingsController::class, 'destroySla'])->name('settings.sla.destroy');
        Route::post('/settings/departments', [SettingsController::class, 'storeDepartment'])->name('settings.departments.store');
        Route::put('/settings/departments/{department}', [SettingsController::class, 'updateDepartment'])->name('settings.departments.update');
        Route::delete('/settings/departments/{department}', [SettingsController::class, 'destroyDepartment'])->name('settings.departments.destroy');
        Route::post('/settings/topics', [SettingsController::class, 'storeTopic'])->name('settings.topics.store');
        Route::put('/settings/topics/{topic}', [SettingsController::class, 'updateTopic'])->name('settings.topics.update');
        Route::delete('/settings/topics/{topic}', [SettingsController::class, 'destroyTopic'])->name('settings.topics.destroy');

        Route::get('/forms', [FormFieldController::class, 'index'])->name('settings.forms.index');
        Route::get('/forms/new', [FormFieldController::class, 'create'])->name('settings.forms.create');
        Route::get('/forms/{scope}', [FormFieldController::class, 'show'])->where('scope', 'topic-[0-9]+')->name('settings.forms.show');
        Route::post('/forms', [FormFieldController::class, 'store'])->name('settings.forms.store');
        Route::put('/forms/{field}', [FormFieldController::class, 'update'])->name('settings.forms.update');
        Route::put('/forms/{field}/choices', [FormFieldController::class, 'choices'])->name('settings.forms.choices');
        Route::delete('/forms/{field}', [FormFieldController::class, 'destroy'])->name('settings.forms.destroy');
    });
});
