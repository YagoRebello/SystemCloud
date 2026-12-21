<?php

namespace App\Http\Controllers\Finance;

use App\Enums\FinanceCategoryKind;
use App\Models\FinanceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceCategoryController extends FinanceController
{
    public function index(Request $request): View
    {
        $user = $this->prepare($request);

        return view('finance.categories.index', [
            'categories' => FinanceCategory::query()->forUser($user)->orderBy('name')->get(),
            'kinds' => FinanceCategoryKind::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->prepare($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('finance_categories', 'name')->where('user_id', $user->id)],
            'kind' => ['required', Rule::enum(FinanceCategoryKind::class)],
        ]);

        FinanceCategory::query()->create($data + ['user_id' => $user->id, 'is_system' => false]);

        return redirect()->route('finance.categories.index')->with('status', 'Categoria cadastrada.');
    }
}
