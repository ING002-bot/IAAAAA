<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;

/*
|--------------------------------------------------------------------------
| Rutas públicas (sin autenticación)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    // Si ya estás logueado redirige directo a marcación; si no, al login
    return auth()->check()
        ? redirect()->route('attendance.marker')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    /** ✏️ Login **/
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
         ->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    /** 🔒 Logout **/
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
         ->name('logout');

    /** 🔐 Registro facial (fase previa a marcación) **/
    Route::get('register-face', [AttendanceController::class, 'showFaceRegister'])
         ->name('attendance.register_face');
    Route::post('register-face', [AttendanceController::class, 'storeFaceRegister'])
         ->name('attendance.register_face.store');

    /** 📸 Marcación de asistencia (entrada/salida) **/
    Route::get('attendance/marker', [AttendanceController::class, 'showMarker'])
         ->name('attendance.marker');
    Route::post('attendance/marker', [AttendanceController::class, 'mark'])
         ->name('attendance.mark');

    /** ✅ End‑point JS para saber si ya marcó hoy **/
    Route::get('attendance/check-status', [AttendanceController::class, 'checkStatus'])
         ->name('attendance.check_status');

    /** 🔍 JSON con usuarios que ya registraron descriptor facial **/
    Route::get('attendance/users-with-descriptor', [AttendanceController::class, 'getUsersWithDescriptor'])
         ->name('attendance.users_with_descriptor_json');
});

/*
|--------------------------------------------------------------------------
| /incluye las rutas de registro, restablecimiento, confirmación, etc. |
| si usaste Laravel Breeze con `breeze:install`.                      |
|--------------------------------------------------------------------------
*/
require __DIR__ . '/auth.php';
