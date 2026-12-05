<?php

namespace App\Auth;

use App\Support\Wordpress\PasswordWordpress;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Come il provider Eloquent di Laravel, ma accetta anche la password del
 * vecchio WordPress (colonna legacy_password) per gli account migrati.
 * Al primo accesso riuscito la password viene salvata con l'hash di
 * Laravel e quella di WordPress viene cancellata.
 */
class UtentiProvider extends EloquentUserProvider
{
    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        if (! is_string($password) || $password === '') {
            return false;
        }

        $legacy = $user->legacy_password ?? null;

        if ($legacy === null) {
            return parent::validateCredentials($user, $credentials);
        }

        if (! PasswordWordpress::verifica($password, $legacy)) {
            return false;
        }

        $user->forceFill([
            'password' => $this->hasher->make($password),
            'legacy_password' => null,
        ])->save();

        return true;
    }
}
