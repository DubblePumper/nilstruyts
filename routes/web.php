<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortfolioController::class, 'index'])->name('home');
Route::get('/projecten/{project:slug}', [PortfolioController::class, 'show'])->name('projects.show');
Route::get('/privacy', [PortfolioController::class, 'privacy'])->name('privacy');
Route::get('/sitemap.xml', [PortfolioController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PortfolioController::class, 'robots'])->name('robots');
Route::post('/contact', ContactController::class)->middleware('throttle:5,1')->name('contact');

require __DIR__.'/admin.php';
