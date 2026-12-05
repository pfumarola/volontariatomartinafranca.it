<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Crea (o promuove) un super admin. Pensato per il primo accesso su Plesk.
 */
class CreaSuperAdmin extends Command
{
    protected $signature = 'app:crea-super-admin
        {--name= : Nome}
        {--email= : Email}
        {--password= : Password (sconsigliato: meglio inserirla quando richiesta)}';

    protected $description = 'Crea un utente super admin (CAV) o promuove un utente esistente';

    public function handle(): int
    {
        $email = $this->option('email') ?: text('Email', required: true);

        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            $existing->forceFill(['is_super_admin' => true])->save();
            $this->info("{$email} è ora super admin.");

            return self::SUCCESS;
        }

        $data = [
            'name' => $this->option('name') ?: text('Nome', required: true),
            'email' => $email,
            'password' => $this->option('password') ?: password('Password (almeno 10 caratteri)', required: true),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User;
        $user->forceFill([...$data, 'is_super_admin' => true])->save();

        $this->info("Super admin {$email} creato.");

        return self::SUCCESS;
    }
}
