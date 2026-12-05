<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\FactController;
use App\Http\Controllers\SourceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/media/sources/{source}', [SourceController::class, 'media'])->name('media.source');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [BusinessController::class, 'index'])->name('dashboard');
    Route::resource('businesses', BusinessController::class);

    Route::prefix('/businesses/{business}/sources')->name('businesses.sources.')->group(function () {
        Route::get('/', [SourceController::class, 'index'])->name('index');
        Route::post('/url', [SourceController::class, 'storeUrl'])->name('url');
        Route::post('/document', [SourceController::class, 'storeDocument'])->name('document');
        Route::post('/image', [SourceController::class, 'storeImage'])->name('image');
        Route::post('/manual', [SourceController::class, 'storeManual'])->name('manual');
        Route::post('/{source}/extract', [SourceController::class, 'reextract'])->name('extract');
        Route::delete('/{source}', [SourceController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('/businesses/{business}/facts')->name('businesses.facts.')->group(function () {
        Route::get('/', [FactController::class, 'index'])->name('index');
        Route::post('/extract', [FactController::class, 'extract'])->name('extract');
        Route::post('/', [FactController::class, 'store'])->name('store');
        Route::post('/{fact}/confirm', [FactController::class, 'confirm'])->name('confirm');
        Route::post('/{fact}/reject', [FactController::class, 'reject'])->name('reject');
    });
});
