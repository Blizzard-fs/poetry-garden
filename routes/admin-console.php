<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

Artisan::command('garden:admin', function () {
    if (User::query()->exists()) {
        $this->error('Er bestaat al een beheerder.');

        return 1;
    }
    $email = trim((string) $this->ask('E-mailadres'));
    $password = $this->secret('Wachtwoord (minimaal 14 tekens, maximaal 72 bytes)');
    if (! is_string($password) || strlen($password) > 72 || Validator::make(
        ['email' => $email, 'password' => $password],
        ['email' => 'required|email|max:254', 'password' => 'required|string|min:14']
    )->fails() || $password !== $this->secret('Herhaal het wachtwoord')) {
        $this->error('Controleer het e-mailadres en de twee wachtwoorden.');

        return 1;
    }
    $user = new User;
    $user->forceFill(['id' => 1, 'name' => 'Redactie', 'email' => $email, 'password' => Hash::make($password)])->save();
    $this->info('De beheerder is aangemaakt.');

    return 0;
})->purpose('Maak de enige beheerder aan');
