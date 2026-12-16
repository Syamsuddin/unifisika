<?php

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ProposalController;
use App\Http\Controllers\Admin\AiBatchController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExperimentController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PersonController as AdminPersonController;
use App\Http\Controllers\Admin\ProblemController;
use App\Http\Controllers\Admin\RelationController;
use App\Http\Controllers\Admin\RevisionController;
use App\Http\Controllers\Admin\SourceController;
use App\Http\Controllers\Admin\TheoryController as AdminTheoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VariableController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\AskController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Curation\ReviewController;
use App\Http\Controllers\GraphController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\TheoryController;
use App\Http\Controllers\VariableController as PublicVariableController;
use App\Http\Controllers\ViewController;
use Illuminate\Support\Facades\Route;

// Rute situs — sumber tunggal: docs/08_ARCHITECTURE.md §Peta Rute.

// F-01 — publik
Route::get('/graf.json', [GraphController::class, 'show'])->name('graph');
Route::get('/teori/{theory:slug}', [TheoryController::class, 'show'])->name('theory.show');

// F-25 — beranda bola graf (Mode Pembaruan 2026-12-16)
Route::get('/', [ViewController::class, 'home'])->name('home');

// F-06 — publik (pindah dari `/`, Mode Pembaruan 2026-12-16)
Route::get('/head-to-head', [ViewController::class, 'headToHead'])->name('head-to-head');

// F-02 — publik
Route::get('/peta', [ViewController::class, 'relationMap'])->name('map');

// F-25 — publik
Route::get('/graf-3d', [ViewController::class, 'graph3d'])->name('graph3d');

// F-03 — publik
Route::get('/waktu', [ViewController::class, 'timeline'])->name('timeline');

// F-09 — publik
Route::get('/penyatuan', [ViewController::class, 'unificationTree'])->name('unification');

// F-04 — publik
Route::get('/tokoh', [PersonController::class, 'index'])->name('people.index');
Route::get('/tokoh/{person:slug}', [PersonController::class, 'show'])->name('people.show');

// F-07 — publik
Route::get('/variabel', [PublicVariableController::class, 'index'])->name('variables.index');
Route::get('/variabel/{variable:slug}', [PublicVariableController::class, 'show'])->name('variables.show');

// F-08 — publik
Route::get('/konstanta', [ViewController::class, 'constantCube'])->name('constants');

// F-10 — publik
Route::get('/rezim', [AnalysisController::class, 'regimes'])->name('regimes');

// F-11 — publik
Route::get('/frontier', [AnalysisController::class, 'frontier'])->name('frontier');
Route::get('/frontier/{problem:slug}', [AnalysisController::class, 'problem'])->name('frontier.show');

// F-12 — publik
Route::get('/konflik', [AnalysisController::class, 'conflicts'])->name('conflicts');

// F-13 — publik
Route::get('/kandidat', [AnalysisController::class, 'candidates'])->name('candidates');
Route::get('/kandidat/{theory:slug}', [AnalysisController::class, 'candidate'])->name('candidates.show');

// F-14 — publik
Route::get('/jalur', [AnalysisController::class, 'path'])->name('path');
Route::post('/jalur', [AnalysisController::class, 'findPath'])->middleware('throttle:path')->name('path.find');

// F-18 — publik
Route::get('/tanya', [AskController::class, 'show'])->name('ask');
Route::post('/tanya', [AskController::class, 'ask'])->middleware('throttle:ask')->name('ask.submit');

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

// F-17 — pengguna (auth + verified): usulan; simpan dibatasi 20/jam per pengguna (docs/21)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/akun/usulan', [ProposalController::class, 'index'])->name('proposals.index');
    Route::get('/akun/usulan/buat', [ProposalController::class, 'create'])->name('proposals.create');
    Route::post('/akun/usulan', [ProposalController::class, 'store'])->middleware('throttle:proposals')->name('proposals.store');
});

// F-17 — kurator (auth + verified + role:curator,admin): antrean tinjauan
Route::middleware(['auth', 'verified', 'role:curator,admin'])->prefix('kurasi')->name('curation.')->group(function () {
    Route::get('/tinjauan', [ReviewController::class, 'index'])->name('reviews.index');
    Route::get('/tinjauan/{proposal}', [ReviewController::class, 'show'])->name('reviews.show');
    Route::post('/tinjauan/{proposal}/sahkan', [ReviewController::class, 'approve'])->name('reviews.approve');
    Route::post('/tinjauan/{proposal}/tolak', [ReviewController::class, 'reject'])->name('reviews.reject');
    // Mode Pembaruan 2026-12-13: jadikan sumber dari rujukan usulan (docs/05, docs/08).
    Route::post('/tinjauan/{proposal}/sumber', [ReviewController::class, 'storeSource'])->name('reviews.source');
});

// F-05 (+ rute relasi F-02, media F-04, masalah terbuka F-11, kandidat F-13, impor/ekspor F-16, sumber + riwayat F-21) — admin (auth + verified + role:admin)
Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'show'])->name('index');

    Route::get('/teori', [AdminTheoryController::class, 'index'])->name('teori.index');
    Route::get('/teori/buat', [AdminTheoryController::class, 'create'])->name('teori.create');
    Route::post('/teori', [AdminTheoryController::class, 'store'])->name('teori.store');
    Route::get('/teori/{theory}/ubah', [AdminTheoryController::class, 'edit'])->name('teori.edit');
    Route::put('/teori/{theory}', [AdminTheoryController::class, 'update'])->name('teori.update');
    Route::delete('/teori/{theory}', [AdminTheoryController::class, 'destroy'])->name('teori.destroy');

    Route::get('/tokoh', [AdminPersonController::class, 'index'])->name('tokoh.index');
    Route::get('/tokoh/buat', [AdminPersonController::class, 'create'])->name('tokoh.create');
    Route::post('/tokoh', [AdminPersonController::class, 'store'])->name('tokoh.store');
    Route::get('/tokoh/{person}/ubah', [AdminPersonController::class, 'edit'])->name('tokoh.edit');
    Route::put('/tokoh/{person}', [AdminPersonController::class, 'update'])->name('tokoh.update');
    Route::delete('/tokoh/{person}', [AdminPersonController::class, 'destroy'])->name('tokoh.destroy');

    Route::get('/variabel', [VariableController::class, 'index'])->name('variabel.index');
    Route::get('/variabel/buat', [VariableController::class, 'create'])->name('variabel.create');
    Route::post('/variabel', [VariableController::class, 'store'])->name('variabel.store');
    Route::get('/variabel/{variable}/ubah', [VariableController::class, 'edit'])->name('variabel.edit');
    Route::put('/variabel/{variable}', [VariableController::class, 'update'])->name('variabel.update');
    Route::delete('/variabel/{variable}', [VariableController::class, 'destroy'])->name('variabel.destroy');

    Route::get('/eksperimen', [ExperimentController::class, 'index'])->name('eksperimen.index');
    Route::get('/eksperimen/buat', [ExperimentController::class, 'create'])->name('eksperimen.create');
    Route::post('/eksperimen', [ExperimentController::class, 'store'])->name('eksperimen.store');
    Route::get('/eksperimen/{experiment}/ubah', [ExperimentController::class, 'edit'])->name('eksperimen.edit');
    Route::put('/eksperimen/{experiment}', [ExperimentController::class, 'update'])->name('eksperimen.update');
    Route::delete('/eksperimen/{experiment}', [ExperimentController::class, 'destroy'])->name('eksperimen.destroy');

    // F-11 — masalah terbuka
    Route::get('/masalah', [ProblemController::class, 'index'])->name('masalah.index');
    Route::get('/masalah/buat', [ProblemController::class, 'create'])->name('masalah.create');
    Route::post('/masalah', [ProblemController::class, 'store'])->name('masalah.store');
    Route::get('/masalah/{problem}/ubah', [ProblemController::class, 'edit'])->name('masalah.edit');
    Route::put('/masalah/{problem}', [ProblemController::class, 'update'])->name('masalah.update');
    Route::delete('/masalah/{problem}', [ProblemController::class, 'destroy'])->name('masalah.destroy');

    // F-13 — kartu skor kandidat ({theory} = id teori)
    Route::get('/kandidat', [CandidateController::class, 'index'])->name('kandidat.index');
    Route::get('/kandidat/buat', [CandidateController::class, 'create'])->name('kandidat.create');
    Route::post('/kandidat', [CandidateController::class, 'store'])->name('kandidat.store');
    Route::get('/kandidat/{theory}/ubah', [CandidateController::class, 'edit'])->name('kandidat.edit');
    Route::put('/kandidat/{theory}', [CandidateController::class, 'update'])->name('kandidat.update');
    Route::delete('/kandidat/{theory}', [CandidateController::class, 'destroy'])->name('kandidat.destroy');

    // F-16 — impor / ekspor JSON (konfirmasi hanya membuat usulan di antrean tinjauan)
    Route::get('/impor', [ImportController::class, 'index'])->name('import.index');
    Route::post('/impor/pratinjau', [ImportController::class, 'preview'])->name('import.preview');
    Route::post('/impor/konfirmasi', [ImportController::class, 'confirm'])->name('import.confirm');
    Route::get('/ekspor', [ImportController::class, 'export'])->name('export');

    // F-15 — pengisian AI (batch draf → GenerateDraftsJob → usulan di antrean tinjauan)
    Route::get('/ai', [AiBatchController::class, 'index'])->name('ai.index');
    Route::post('/ai', [AiBatchController::class, 'store'])->name('ai.store');
    Route::get('/ai/{batch}', [AiBatchController::class, 'show'])->whereNumber('batch')->name('ai.show');

    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

    Route::post('/teori/{theory}/relasi', [RelationController::class, 'store'])->name('teori.relasi.store');
    Route::delete('/relasi/{relation}', [RelationController::class, 'destroy'])->name('relasi.destroy');

    Route::get('/pengguna', [UserController::class, 'index'])->name('pengguna.index');
    Route::patch('/pengguna/{user}/peran', [UserController::class, 'updateRole'])->name('pengguna.peran');

    // F-21 — sumber, riwayat perubahan, dan kembalikan revisi
    Route::get('/sumber', [SourceController::class, 'index'])->name('sumber.index');
    Route::post('/sumber', [SourceController::class, 'store'])->name('sumber.store');
    Route::put('/sumber/{source}', [SourceController::class, 'update'])->name('sumber.update');
    Route::delete('/sumber/{source}', [SourceController::class, 'destroy'])->name('sumber.destroy');

    Route::get('/riwayat', [RevisionController::class, 'index'])->name('riwayat.index');
    Route::post('/riwayat/{revision}/kembalikan', [RevisionController::class, 'revert'])->name('riwayat.kembalikan');
});
