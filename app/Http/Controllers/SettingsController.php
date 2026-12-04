<?php

namespace App\Http\Controllers;

use App\Enums\NavigatorPreference;
use App\Enums\UserRole;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('settings.edit', [
            'user' => $user,
            'navigators' => NavigatorPreference::cases(),
            'roles' => UserRole::cases(),
            'users' => $user->isAdmin()
                ? User::query()->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $data = $request->safe()->only([
            'name',
            'email',
            'preferred_navigator',
            'default_radius_km',
        ]);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $request->user()->update($data);

        return back()->with('status', 'Configurações salvas.');
    }
}