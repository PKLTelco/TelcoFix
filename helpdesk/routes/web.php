<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\ClientTicketController;
use App\Http\Controllers\FormFieldController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\ClientOnly;
use App\Http\Middleware\StaffOnly;
use Illuminate\Support\Facades\Route;

// ----- Public -----
Route::redirect('/', '/portal');
Route::get('/portal', [PortalController::class, 'index'])->name('portal');
Route::view('/kb', 'kb')->name('kb');

// ----- Sign in and registration (clients register themselves) -----
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,15');
    Route::get('/register', [LoginController::class, 'showRegister'])->name('register');
    Route::post('/register', [LoginController::class, 'register'])->middleware('throttle:10,60');
});

// ----- Any signed-in person -----
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');

    // ----- Clients: their own tickets -----
    Route::middleware(ClientOnly::class)->prefix('my/tickets')->name('my.tickets.')->group(function () {
        Route::get('/', [ClientTicketController::class, 'index'])->name('index');
        Route::get('/create', [ClientTicketController::class, 'create'])->name('create');
        Route::post('/', [ClientTicketController::class, 'store'])->name('store');
        Route::get('/{ticket}', [ClientTicketController::class, 'show'])->name('show');
        Route::post('/{ticket}/reply', [ClientTicketController::class, 'reply'])->name('reply');
    });

    // ----- Staff: agents and admins -----
    Route::middleware(StaffOnly::class)->group(function () {
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
        Route::post('/tickets/{ticket}/entries', [TicketController::class, 'reply'])->name('tickets.reply');
        Route::patch('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    });

    // ----- Admin only -----
    Route::middleware(AdminOnly::class)->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}/departments', [UserController::class, 'updateDepartments'])->name('users.departments');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/sla', [SettingsController::class, 'storeSla'])->name('settings.sla.store');
        Route::put('/settings/sla/{plan}/default', [SettingsController::class, 'defaultSla'])->name('settings.sla.default');
        Route::delete('/settings/sla/{plan}', [SettingsController::class, 'destroySla'])->name('settings.sla.destroy');
        Route::post('/settings/departments', [SettingsController::class, 'storeDepartment'])->name('settings.departments.store');
        Route::put('/settings/departments/{department}', [SettingsController::class, 'updateDepartment'])->name('settings.departments.update');
        Route::delete('/settings/departments/{department}', [SettingsController::class, 'destroyDepartment'])->name('settings.departments.destroy');
        Route::post('/settings/topics', [SettingsController::class, 'storeTopic'])->name('settings.topics.store');
        Route::put('/settings/topics/{topic}', [SettingsController::class, 'updateTopic'])->name('settings.topics.update');
        Route::delete('/settings/topics/{topic}', [SettingsController::class, 'destroyTopic'])->name('settings.topics.destroy');

        Route::get('/forms', [FormFieldController::class, 'index'])->name('settings.forms.index');
        Route::post('/forms', [FormFieldController::class, 'store'])->name('settings.forms.store');
        Route::put('/forms/{field}', [FormFieldController::class, 'update'])->name('settings.forms.update');
        Route::delete('/forms/{field}', [FormFieldController::class, 'destroy'])->name('settings.forms.destroy');
    });
});
