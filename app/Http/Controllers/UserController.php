<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(): Response
    {
        return Inertia::render('users/Index', [
            'users' => User::query()
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'role', 'is_active', 'email_verified_at']),
            'roles' => collect(UserRole::cases())->map(fn (UserRole $role) => [
                'value' => $role->value,
                'label' => $role->label(),
            ]),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var array{name: string, email: string} $data */
        $data = $request->safe()->only(['name', 'email']);
        $user = $this->users->create($data, UserRole::from($request->validated('role')));
        $sent = $this->users->sendAccessLink($user);

        Inertia::flash('toast', $sent
            ? ['type' => 'success', 'message' => 'Usuario creado. Se envió el enlace de acceso a su correo.']
            : ['type' => 'warning', 'message' => 'Usuario creado, pero no se pudo enviar el enlace de acceso.']);

        return to_route('users.index');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        /** @var array{name: string, email: string} $data */
        $data = $request->safe()->only(['name', 'email']);
        $this->users->update(
            $user,
            $data,
            UserRole::from($request->validated('role')),
            $request->boolean('is_active'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario actualizado.']);

        return to_route($request->user()?->is($user) ? 'dashboard' : 'users.index');
    }
}
