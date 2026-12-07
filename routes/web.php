<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\FactController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\PublishController;
use App\Http\Controllers\SourceController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/sites/{slug}', [PublishController::class, 'showPublic'])->name('sites.public');
Route::post('/sites/{slug}/inquire', [InquiryController::class, 'storePublic'])
    ->middleware('throttle:10,1')
    ->name('sites.inquire');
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

    Route::prefix('/businesses/{business}/website')->name('businesses.websites.')->group(function () {
        Route::get('/', [WebsiteController::class, 'show'])->name('show');
        Route::post('/generate', [WebsiteController::class, 'generate'])->name('generate');
        Route::get('/{website}/preview', [WebsiteController::class, 'preview'])->name('preview');
        Route::get('/{website}/export', [WebsiteController::class, 'exportHtml'])->name('export');
        Route::post('/{website}/sections', [WebsiteController::class, 'addSection'])->name('sections.store');
        Route::patch('/{website}/sections/{section}', [WebsiteController::class, 'updateSection'])->name('sections.update');
        Route::post('/{website}/sections/{section}/regenerate', [WebsiteController::class, 'regenerateSection'])->name('sections.regenerate');
        Route::post('/{website}/sections/{section}/move', [WebsiteController::class, 'moveSection'])->name('sections.move');
        Route::delete('/{website}/sections/{section}', [WebsiteController::class, 'destroySection'])->name('sections.destroy');
        Route::patch('/{website}/theme', [WebsiteController::class, 'updateTheme'])->name('theme.update');
        Route::post('/{website}/translate', [WebsiteController::class, 'translate'])->name('translate');
        Route::post('/{website}/publish', [PublishController::class, 'publish'])->name('publish');
        Route::post('/{website}/unpublish', [PublishController::class, 'unpublish'])->name('unpublish');
        Route::post('/{website}/versions/{version}/restore', [PublishController::class, 'restore'])->name('versions.restore');
    });

    Route::prefix('/businesses/{business}/inquiries')->name('businesses.inquiries.')->group(function () {
        Route::get('/', [InquiryController::class, 'index'])->name('index');
        Route::patch('/{inquiry}', [InquiryController::class, 'updateStatus'])->name('update');
        Route::delete('/{inquiry}', [InquiryController::class, 'destroy'])->name('destroy');
    });
});
