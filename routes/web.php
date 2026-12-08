<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Landlord\CaretakerController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// ---- Guests ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'password'])->middleware('throttle:login')->name('login.password');
    Route::post('/login/otp', [LoginController::class, 'sendOtp'])->middleware('throttle:otp')->name('login.otp.send');
    Route::get('/login/otp', [LoginController::class, 'showOtp'])->name('login.otp');
    Route::post('/login/otp/verify', [LoginController::class, 'verifyOtp'])->middleware('throttle:login')->name('login.otp.verify');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:login');
});

// ---- Signed in ----
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/home', [WorkspaceController::class, 'home'])->name('home');
    Route::get('/workspace', [WorkspaceController::class, 'choose'])->name('workspace.choose');
    Route::post('/workspace', [WorkspaceController::class, 'switch'])->name('workspace.switch');

    // Modules still being built: one page that says which stage brings them.
    Route::get('/soon/{module}', function (string $module) {
        $info = config("navigation.soon.{$module}") ?? abort(404);

        return view('soon', ['name' => $info[0], 'stage' => $info[1], 'description' => $info[2]]);
    })->name('soon');

    Route::prefix('landlord')->name('landlord.')->middleware('role:landlord')->group(function () {
        Route::get('/', [DashboardController::class, 'landlord'])->name('dashboard');
        Route::get('/caretakers', [CaretakerController::class, 'index'])->name('caretakers');
        Route::post('/caretakers', [CaretakerController::class, 'store'])->name('caretakers.store');
        Route::put('/caretakers/{membership}', [CaretakerController::class, 'update'])->whereNumber('membership')->name('caretakers.update');
        Route::delete('/caretakers/{membership}', [CaretakerController::class, 'destroy'])->whereNumber('membership')->name('caretakers.destroy');
    });

    Route::prefix('caretaker')->name('caretaker.')->middleware('role:caretaker')->group(function () {
        Route::get('/', [DashboardController::class, 'caretaker'])->name('dashboard');
    });

    Route::prefix('tenant')->name('tenant.')->middleware('role:tenant')->group(function () {
        Route::get('/', [DashboardController::class, 'tenant'])->name('dashboard');
    });

    Route::prefix('admin')->name('admin.')->middleware('platform.admin')->group(function () {
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts');
    });
});

// ---- Public QR pay pages (built in stage 3; names reserved so Unit::payUrl() works) ----
Route::get('/pay/u/{token}', fn () => abort(404))->name('pay.unit');
Route::get('/pay/p/{token}', fn () => abort(404))->name('pay.property');
