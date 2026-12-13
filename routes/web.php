<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/lang/{locale}', [HomeController::class, 'switchLocale'])->name('lang.switch');

Route::post('/leads', [LeadController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('leads.store');

Route::post('/promo-codes/verify', [LeadController::class, 'verifyPromo'])
    ->middleware('throttle:15,1')
    ->name('promo-codes.verify');

Route::get('/sitemap.xml', [HomeController::class, 'sitemap'])->name('sitemap');