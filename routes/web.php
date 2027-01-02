<?php

use App\Http\Controllers\AsetBenihController;
use App\Http\Controllers\LahanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekomendasiController;
use App\Http\Controllers\RencanaBudidayaController;
use App\Http\Controllers\TugasController;
use App\Http\Controllers\UsahaController;
use App\Http\Controllers\WorkerInvitationController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'auth.session', 'verified', 'peran:pemilik'])->name('dashboard');

Route::get('/worker/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'auth.session', 'peran:pekerja'])->name('worker.dashboard');

Route::get('/undangan/{token}', [WorkerInvitationController::class, 'show'])->name('undangan.show');
Route::post('/undangan/{token}', [WorkerInvitationController::class, 'activate'])
    ->middleware('throttle:20,1')->name('undangan.activate');

Route::middleware(['auth', 'auth.session', 'peran:pemilik'])->group(function () {
    Route::get('/rekomendasi', [RekomendasiController::class, 'index'])->name('rekomendasi.index');
    Route::get('/rekomendasi/{id}', [RekomendasiController::class, 'show'])->whereNumber('id')->name('rekomendasi.show');
    Route::post('/rekomendasi/{id}/keputusan', [RekomendasiController::class, 'keputusan'])
        ->whereNumber('id')->name('rekomendasi.keputusan');
    Route::get('/rencana-budidaya', [RencanaBudidayaController::class, 'index'])->name('rencana-budidaya.index');
    Route::get('/rencana-budidaya/{id}', [RencanaBudidayaController::class, 'show'])
        ->whereNumber('id')->name('rencana-budidaya.show');
    Route::post('/rencana-budidaya', [RencanaBudidayaController::class, 'store'])->name('rencana-budidaya.store');
    Route::resource('tugas', TugasController::class)
        ->only(['store', 'update', 'destroy'])->parameters(['tugas' => 'tugas'])->whereNumber('tugas');
    Route::post('/undangan', [WorkerInvitationController::class, 'store'])
        ->middleware('throttle:10,1')->name('undangan.store');
    Route::resource('aset-benih', AsetBenihController::class)
        ->except(['create', 'edit'])->whereNumber('aset_benih');
    Route::resource('lahan', LahanController::class)
        ->except(['create', 'edit'])->whereNumber('lahan');
    Route::resource('usaha', UsahaController::class)
        ->only(['index', 'store', 'update', 'destroy'])->whereNumber('usaha');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/tugas', [TugasController::class, 'index'])->name('tugas.index');
    Route::get('/tugas/{tugas}', [TugasController::class, 'show'])->whereNumber('tugas')->name('tugas.show');
    Route::patch('/tugas/{tugas}/status', [TugasController::class, 'updateStatus'])
        ->middleware('peran:pekerja')->whereNumber('tugas')->name('tugas.status');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
