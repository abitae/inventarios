<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * Create the user without a usable password; they set it from the emailed link.
     *
     * @param  array{name: string, email: string}  $data
     */
    public function create(array $data, UserRole $role): User
    {
        $user = new User([...$data, 'password' => Str::password(40)]);
        $user->forceFill(['role' => $role, 'is_active' => true])->save();

        return $user;
    }

    /**
     * @param  array{name: string, email: string}  $data
     */
    public function update(User $user, array $data, UserRole $role, bool $isActive): User
    {
        return DB::transaction(function () use ($user, $data, $role, $isActive): User {
            $administrators = User::query()
                ->where('role', UserRole::Administrador)
                ->where('is_active', true)
                ->lockForUpdate()
                ->pluck('id');

            $staysAdministrator = $role === UserRole::Administrador && $isActive;

            if (! $staysAdministrator && $administrators->all() === [$user->id]) {
                throw ValidationException::withMessages([
                    'role' => 'Debe quedar al menos un administrador activo.',
                ]);
            }

            $user->fill($data);

            if ($user->isDirty('email')) {
                $user->forceFill(['email_verified_at' => null]);
            }

            $user->forceFill(['role' => $role, 'is_active' => $isActive])->save();

            return $user;
        });
    }

    public function sendAccessLink(User $user): bool
    {
        return Password::sendResetLink(['email' => $user->email]) === Password::RESET_LINK_SENT;
    }
}
