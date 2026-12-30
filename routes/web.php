<?php

use App\Http\Controllers\AsetBenihController;
use App\Http\Controllers\LahanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UsahaController;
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

Route::middleware(['auth', 'auth.session', 'peran:pemilik'])->group(function () {
    Route::resource('aset-benih', AsetBenihController::class)
        ->except(['create', 'edit'])->whereNumber('aset_benih');
    Route::resource('lahan', LahanController::class)
        ->except(['create', 'edit'])->whereNumber('lahan');
    Route::resource('usaha', UsahaController::class)
        ->only(['index', 'store', 'update', 'destroy'])->whereNumber('usaha');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
