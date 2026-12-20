<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

Route::prefix('beheer')->group(function (): void {
    Route::get('inloggen', [SessionController::class, 'create'])->name('login');
    Route::post('inloggen', [SessionController::class, 'store'])->middleware(['guest', 'throttle:admin-login'])->name('admin.login');

    Route::middleware(['auth', 'auth.session', 'can:manage-portfolio'])->name('admin.')->group(function (): void {
        Route::post('uitloggen', [SessionController::class, 'destroy'])->name('logout');

        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::patch('projecten/{project}/volgorde', [ProjectController::class, 'move'])->name('projects.move');
        Route::resource('projecten', ProjectController::class)
            ->except(['index', 'show'])->parameters(['projecten' => 'project'])->names('projects');
        Route::resource('categorieen', CategoryController::class)
            ->except(['show'])->parameters(['categorieen' => 'category'])->names('categories');
        Route::resource('diensten', ServiceController::class)
            ->except(['show'])->parameters(['diensten' => 'service'])->names('services');

        Route::get('website', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('website', [SettingController::class, 'update'])->name('settings.update');

        Route::get('berichten', [MessageController::class, 'index'])->name('messages.index');
        Route::delete('berichten/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
    });
});
