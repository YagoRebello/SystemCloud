<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class UserController extends Controller
{
    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::query()->create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'role' => $request->enum('role', UserRole::class),
        ]);

        return back()->with('status', 'Usuário criado.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'role' => $request->enum('role', UserRole::class),
        ];

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $newRole = $request->enum('role', UserRole::class);

        if ($user->isAdmin() && $newRole === UserRole::Member) {
            $this->abortIfLastAdmin($user);
        }

        $data['role'] = $newRole;
        $user->update($data);

        return back()->with('status', 'Usuário atualizado.');
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->id === auth()->id(), 403, 'Você não pode excluir a própria conta aqui.');

        if ($user->isAdmin()) {
            $this->abortIfLastAdmin($user);
        }

        $user->delete();

        return back()->with('status', 'Usuário removido.');
    }

    private function abortIfLastAdmin(User $user): void
    {
        $adminCount = User::query()->where('role', UserRole::Admin)->count();

        abort_if($user->isAdmin() && $adminCount <= 1, 422, 'Não é possível remover o último administrador.');
    }
}