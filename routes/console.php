<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('zayn:api-token {name=antigravity}', function (string $name) {
    $user = User::query()
        ->where('email', 'contact@zaynlondji.com')
        ->where('is_admin', true)
        ->first()
        ?? User::query()->where('is_admin', true)->orderBy('id')->first();

    if (! $user) {
        $this->error('Aucun administrateur trouvé. Lancez php artisan db:seed après avoir configuré ZAYN_ADMIN_PASSWORD.');

        return 1;
    }

    $token = $user->createToken($name, ['posts:publish'])->plainTextToken;
    $this->info("Token Sanctum créé pour [{$name}] :");
    $this->line($token);

    return 0;
})->purpose('Génère un Bearer token API pour publier des articles en 1 clic depuis Antigravity ou Codex');
