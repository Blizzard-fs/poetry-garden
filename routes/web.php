<?php

use App\Http\Controllers\GardenController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GardenController::class, 'home'])->name('home');
Route::get('/bundels', [GardenController::class, 'bundles'])->name('bundles');
Route::get('/bundels/{slug}', [GardenController::class, 'bundle'])->name('bundle');
Route::get('/gedichten/{slug}', [GardenController::class, 'poem'])->name('poem');
Route::view('/over-de-auteur', 'about')->name('about');
Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/contact', 'contact')->name('contact');
Route::get('/sitemap.xml', [GardenController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /admin\nSitemap: ".rtrim(config('app.url'), '/')."/sitemap.xml\n", 200, ['Content-Type' => 'text/plain']));

require __DIR__.'/admin.php';
