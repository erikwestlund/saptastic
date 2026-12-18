<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ArtifactController;
use App\Http\Controllers\ConnectionController;
use App\Http\Controllers\GuidelineController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\SkillController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/', 'login')->name('login');
    Route::post('/login', [AccountController::class, 'send'])->middleware('throttle:6,1')->name('send');
    Route::post('/verify', [AccountController::class, 'verify'])->middleware('throttle:10,1')->name('verify')->block(10, 10);
});
Route::get('/publications/{publication}/file', [PublicationController::class, 'file'])->middleware('signed')->name('publications.file');
Route::get('/library/{artifact}/file/{version}', [ArtifactController::class, 'file'])
    ->whereNumber('version')->middleware('signed')->name('artifacts.file');
Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
    Route::resource('guidelines', GuidelineController::class);
    Route::resource('skills', SkillController::class);
    Route::resource('publications', PublicationController::class)->only(['index', 'show', 'destroy']);
    Route::post('/publications', [PublicationController::class, 'store'])->middleware('throttle:10,60')->name('publications.store');
    Route::get('/publications/{publication}/download', [PublicationController::class, 'download'])->name('publications.download');
    Route::resource('library', ArtifactController::class)
        ->parameters(['library' => 'artifact'])->names('artifacts')->only(['index', 'show', 'create', 'store', 'destroy']);
    Route::post('/library/{artifact}/revisions', [ArtifactController::class, 'revise'])->name('artifacts.revise');
    Route::get('/library/{artifact}/download/{version}', [ArtifactController::class, 'download'])
        ->whereNumber('version')->name('artifacts.download');
    Route::resource('connections', ConnectionController::class)->only(['index', 'store', 'update', 'destroy']);
});
