<?php

use App\Http\Controllers\Api\V1\BranchController;
use App\Http\Controllers\Api\V1\PathController;
use App\Http\Controllers\Api\V1\ProblemController;
use App\Http\Controllers\Api\V1\TheoryController;
use App\Http\Controllers\Api\V1\ToeIndexController;
use App\Http\Controllers\Api\V1\VariableController;
use Illuminate\Support\Facades\Route;

// F-23 — API baca publik v1. Sumber tunggal rute: docs/08_ARCHITECTURE.md §Peta Rute; kontrak: §API baca v1.
// Grup `api`: tanpa sesi, cookie, dan CSRF. Hanya GET; metode lain → 405 (amplop JSON, bootstrap/app.php).
Route::prefix('v1')->middleware('throttle:api-v1')->name('api.v1.')->group(function () {
    Route::get('/rumpun', [BranchController::class, 'index'])->name('branches');
    Route::get('/teori', [TheoryController::class, 'index'])->name('theories');
    Route::get('/teori/{slug}', [TheoryController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('theories.show');
    Route::get('/teori/{slug}/relasi', [TheoryController::class, 'relations'])->where('slug', '[a-z0-9-]+')->name('theories.relations');
    // Slug variabel peka huruf besar-kecil (docs/07 variables.slug, mis. `G` ≠ `g`).
    Route::get('/variabel/{slug}', [VariableController::class, 'show'])->where('slug', '[A-Za-z0-9-]+')->name('variables.show');
    Route::get('/masalah', [ProblemController::class, 'index'])->name('problems');
    Route::get('/jalur', [PathController::class, 'show'])->name('path');
    Route::get('/indeks', [ToeIndexController::class, 'show'])->name('index');
});
