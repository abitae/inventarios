<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserAccessLinkController extends Controller
{
    public function store(User $user, UserService $users): RedirectResponse
    {
        Inertia::flash('toast', $users->sendAccessLink($user)
            ? ['type' => 'success', 'message' => 'Se envió el enlace de acceso a '.$user->email.'.']
            : ['type' => 'error', 'message' => 'No se pudo enviar el enlace. Espera un minuto e inténtalo otra vez.']);

        return to_route('users.index');
    }
}
