<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FieldController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index']);
Route::get('/public-data', [PageController::class, 'ledger']);

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/forgot', [AuthController::class, 'showForgot']);
Route::post('/forgot', [AuthController::class, 'forgot']);
Route::get('/reset', [AuthController::class, 'showReset']);
Route::post('/reset', [AuthController::class, 'reset']);

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::match(['get', 'post'], '/dashboard', [DashboardController::class, 'index']);
    Route::get('/report', [ReportController::class, 'create']);
    Route::post('/report', [ReportController::class, 'store']);
    Route::match(['get', 'post'], '/map', [PageController::class, 'map']);
    Route::match(['get', 'post'], '/profile', [PageController::class, 'profile']);
    Route::match(['get', 'post'], '/field', [FieldController::class, 'index'])->middleware('role:Field Officer,Supervisor,Administrator');
    Route::match(['get', 'post'], '/admin', [AdminController::class, 'index'])->middleware('role:Administrator,Supervisor,Page Moderator');
});

Route::match(['get', 'post'], '/track', [ReportController::class, 'show']);

Route::redirect('/index.php', '/');
Route::redirect('/login.php', '/login');
Route::redirect('/dashboard.php', '/dashboard');
Route::redirect('/admin_dashboard.php', '/admin');
Route::redirect('/public_data.php', '/public-data');
Route::redirect('/field_officer.php', '/field');
Route::redirect('/report_fault.php', '/report');
Route::redirect('/map_alerts.php', '/map');
