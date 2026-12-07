<?php

use App\Http\Controllers\GardenAdminController as Garden;
use App\Http\Middleware\GardenAdministrator;
use Illuminate\Support\Facades\Route;

Route::get('/afbeeldingen/{file}', [Garden::class, 'media'])
    ->where('file', '[a-f0-9-]{36}\.(jpg|png|webp)')->name('media.show');
Route::prefix('admin')->name('garden.')->group(function () {
    Route::view('inloggen', 'admin.login')->name('login');
    Route::post('inloggen', [Garden::class, 'login'])->middleware('throttle:5,1')->name('authenticate');
    Route::middleware(GardenAdministrator::class)->group(function () {
        Route::get('/', [Garden::class, 'index'])->name('index');
        Route::post('uitloggen', [Garden::class, 'logout'])->name('logout');
        Route::post('instellingen', [Garden::class, 'settings'])->name('settings');
        Route::post('gedichten/{id}/volgorde', [Garden::class, 'reorder'])->whereNumber('id')->name('reorder');
        Route::whereIn('kind', ['bundels', 'hoofdstukken', 'gedichten'])->group(function () {
            Route::get('{kind}/nieuw', [Garden::class, 'edit'])->name('new');
            Route::post('{kind}/nieuw', [Garden::class, 'save'])->name('create');
            Route::get('{kind}/{id}', [Garden::class, 'edit'])->whereNumber('id')->name('edit');
            Route::post('{kind}/{id}', [Garden::class, 'save'])->whereNumber('id')->name('save');
            Route::get('{kind}/{id}/voorbeeld', [Garden::class, 'preview'])->whereNumber('id')->name('preview');
            Route::post('{kind}/{id}/publiceren', [Garden::class, 'publish'])->whereNumber('id')->name('publish');
            Route::post('{kind}/{id}/intrekken', [Garden::class, 'withdraw'])->whereNumber('id')->name('withdraw');
            Route::post('{kind}/{id}/verwijderen', [Garden::class, 'remove'])->whereNumber('id')->name('remove');
        });
    });
});
