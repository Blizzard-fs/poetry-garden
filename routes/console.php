<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;

Artisan::command('garden:seed', function () {
    app(DatabaseSeeder::class)->run();
    $this->info('De eerste bundel is ingelezen. Bestaande bewerkingen zijn behouden.');
});

require __DIR__.'/admin-console.php';
