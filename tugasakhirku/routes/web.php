<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DataPenggunaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\StokDarahController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController; 
use App\Http\Controllers\Admin\ProfileController as AdminProfileController; // Fix Name Collision

Route::get('/', function () {
    return view('welcome');
});


// Rute untuk guest (belum login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    // Tambahkan rute registrasi jika diperlukan
    
Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

});
// Rute yang membutuhkan autentikasi
Route::middleware(['auth', 'admin'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Old Profile (Restored as requested)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin Dedicated Profile System (popup modal based)
    Route::get('/profil-admin', [AdminProfileController::class, 'index'])->name('admin.profile.index');
    Route::get('/profil-admin/edit', [AdminProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::match(['post', 'put'], '/profil-admin/update', [AdminProfileController::class, 'update'])->name('admin.profile.update');


    // Admin Page - Diperbaiki URI dan syntax
    Route::get('/admin-page', function () {
        return view('admin.dashboard');
    })->name('admin.page');

    // Stok Darah
    Route::get('/stokdarah', [StokDarahController::class, 'index'])->name('stokdarah.index');
    Route::post('/stokdarah/store', [StokDarahController::class, 'store'])->name('stokdarah.store');
    Route::put('/stokdarah/update/{stok}', [StokDarahController::class, 'update'])->name('stokdarah.update');
    Route::delete('/stokdarah/{stok}', [StokDarahController::class, 'destroy'])->name('stokdarah.destroy');

    // Event
    Route::get('/event', [EventController::class, 'index'])->name('event.index');
    Route::post('/event/store', [EventController::class, 'store'])->name('event.store');
    Route::put('/event/update/{id}', [EventController::class, 'update'])->name('event.update');
    Route::delete('/event/{id}', [EventController::class, 'destroy'])->name('event.destroy');

    // Data Pengguna
    Route::get('/datapengguna', [DataPenggunaController::class, 'index'])->name('datapengguna.index');
    Route::post('/datapengguna/store', [DataPenggunaController::class, 'store'])->name('datapengguna.store');
    Route::put('/datapengguna/update/{datapengguna}', [DataPenggunaController::class, 'update'])->name('datapengguna.update');
    Route::delete('/datapengguna/{datapengguna}', [DataPenggunaController::class, 'destroy'])->name('datapengguna.destroy');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});