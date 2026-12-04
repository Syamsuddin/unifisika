<?php

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\GraphController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\TheoryController;
use App\Http\Controllers\ViewController;
use Illuminate\Support\Facades\Route;

// Rute situs — sumber tunggal: docs/08_ARCHITECTURE.md §Peta Rute.

// F-01 — publik
Route::get('/graf.json', [GraphController::class, 'show'])->name('graph');
Route::get('/teori/{theory:slug}', [TheoryController::class, 'show'])->name('theory.show');

// F-02 — publik
Route::get('/peta', [ViewController::class, 'relationMap'])->name('map');

// F-20 — publik
Route::post('/bahasa', [LocaleController::class, 'store'])->name('locale.update');

// F-19 — publik (tamu)
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->middleware('throttle:auth');
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])->middleware('throttle:auth');
    Route::get('/masuk/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/masuk/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    Route::get('/sandi/lupa', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/sandi/lupa', [PasswordController::class, 'email'])->middleware('throttle:auth')->name('password.email');
    Route::get('/sandi/reset/{token}', [PasswordController::class, 'edit'])->name('password.reset');
    Route::post('/sandi/reset', [PasswordController::class, 'update'])->name('password.store');
});

// F-19 — peran `masuk` (docs/08): sesi aktif, belum tentu terverifikasi; halaman
// verifikasi dan keluar harus terjangkau sebelum verifikasi.
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/email/verifikasi', [VerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verifikasi/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verifikasi/kirim', [VerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');
});

// F-19 — pengguna (auth + verified)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/akun/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/akun/profil', [ProfileController::class, 'update'])->name('profile.update');
});
