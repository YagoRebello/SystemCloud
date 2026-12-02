<?php

namespace App\Http\Controllers;

use App\Enums\NavigatorPreference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.edit', [
            'user' => $request->user(),
            'navigators' => NavigatorPreference::cases(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'preferred_navigator' => ['required', Rule::enum(NavigatorPreference::class)],
            'default_radius_km' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $request->user()->update($data);

        return back()->with('status', 'Configurações salvas.');
    }
}
