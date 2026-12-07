<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\FingerspotController;
use Illuminate\Support\Facades\Route;

/*
| Admin panel (web only). The API in routes/api.php is untouched.
*/

Route::redirect('/', '/admin');
Route::get('login', fn () => redirect()->route('admin.login'))->name('login');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');

        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // Devices + Fingerspot commands
        Route::resource('devices', Admin\DeviceController::class);
        Route::post('devices/{device}/check', [Admin\DeviceController::class, 'check'])->name('devices.check');
        Route::get('devices/{device}/reply', [Admin\DeviceController::class, 'reply'])->name('devices.reply');
        Route::post('devices/{device}/info', [Admin\DeviceController::class, 'refreshInfo'])->name('devices.info');
        Route::post('devices/{device}/set-time', [Admin\DeviceController::class, 'setTime'])->name('devices.set-time');
        Route::post('devices/{device}/restart', [Admin\DeviceController::class, 'restart'])->name('devices.restart');
        Route::post('devices/{device}/pins', [Admin\DeviceController::class, 'getAllPin'])->name('devices.pins');
        Route::post('devices/{device}/userinfo', [Admin\DeviceController::class, 'getUserInfo'])->name('devices.userinfo');
        Route::post('devices/{device}/import-user', [Admin\DeviceController::class, 'importUser'])->name('devices.import-user');

        // Employees + device user commands
        Route::resource('employees', Admin\EmployeeController::class);
        Route::post('employees/{employee}/push', [Admin\EmployeeController::class, 'push'])->name('employees.push');
        Route::post('employees/{employee}/fetch', [Admin\EmployeeController::class, 'fetch'])->name('employees.fetch');
        Route::post('employees/{employee}/remove-device', [Admin\EmployeeController::class, 'removeFromDevice'])->name('employees.remove-device');
        Route::post('employees/{employee}/register', [Admin\EmployeeController::class, 'registerOnline'])->name('employees.register');

        // Pull attendance from the machine (Fingerspot get_attlog) by date range
        Route::get('sync', [Admin\SyncController::class, 'index'])->name('sync.index');
        Route::post('sync', [Admin\SyncController::class, 'run'])->name('sync.run');

        // Attendance
        Route::get('attendances/export', [Admin\AttendanceController::class, 'export'])->name('attendances.export');
        Route::post('attendances/reprocess', [Admin\AttendanceController::class, 'reprocess'])->name('attendances.reprocess');
        Route::resource('attendances', Admin\AttendanceController::class)->except(['show']);

        // Reports
        Route::get('reports/daily', [Admin\ReportController::class, 'daily'])->name('reports.daily');
        Route::get('reports/monthly', [Admin\ReportController::class, 'monthly'])->name('reports.monthly');
        Route::get('reports/employee/{employee}', [Admin\ReportController::class, 'employee'])->name('reports.employee');

        // Logs
        Route::get('webhooks', [Admin\LogController::class, 'webhooks'])->name('webhooks.index');
        Route::get('webhooks/{webhook}', [Admin\LogController::class, 'webhook'])->name('webhooks.show');
        Route::get('commands', [Admin\LogController::class, 'commands'])->name('commands.index');
        Route::get('commands/{tran}', [Admin\LogController::class, 'command'])->name('commands.show');

        // Users (login accounts)
        Route::resource('users', Admin\UserController::class)->except(['show']);
        Route::post('users/{user}/revoke-tokens', [Admin\UserController::class, 'revokeTokens'])->name('users.revoke-tokens');

        // Settings & profile
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::post('settings/test', [Admin\SettingController::class, 'test'])->name('settings.test');
        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
    });
});

// Existing route, kept as-is.
Route::get('test', [FingerspotController::class, 'test2']);
