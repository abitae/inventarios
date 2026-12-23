<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('inventory:create-admin')]
#[Description('Crea un usuario administrador')]
class CreateAdministrator extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    public function handle(): int
    {
        $input = [
            'name' => $this->ask('Nombre'),
            'email' => $this->ask('Correo electrónico'),
            'password' => $this->secret('Contraseña'),
            'password_confirmation' => $this->secret('Repite la contraseña'),
        ];

        $validator = Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User($validator->safe()->only(['name', 'email', 'password']));
        $user->forceFill([
            'role' => UserRole::Administrador,
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        $this->info('Administrador creado.');

        return self::SUCCESS;
    }
}
