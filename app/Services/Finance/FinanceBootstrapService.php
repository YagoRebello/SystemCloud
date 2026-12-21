<?php

namespace App\Services\Finance;

use App\Enums\FinanceCategoryKind;
use App\Models\FinanceCategory;
use App\Models\FinanceGoal;
use App\Models\User;

class FinanceBootstrapService
{
    /**
     * @var list<array{name: string, kind: FinanceCategoryKind}>
     */
    private const DEFAULT_CATEGORIES = [
        ['name' => 'Salário', 'kind' => FinanceCategoryKind::Income],
        ['name' => 'Adiantamento salarial', 'kind' => FinanceCategoryKind::Income],
        ['name' => 'Ajuda familiar', 'kind' => FinanceCategoryKind::Income],
        ['name' => 'Presentes', 'kind' => FinanceCategoryKind::Income],
        ['name' => 'Trabalhos extras', 'kind' => FinanceCategoryKind::Income],
        ['name' => 'Reembolsos', 'kind' => FinanceCategoryKind::Income],
        ['name' => 'Outras receitas', 'kind' => FinanceCategoryKind::Income],
        ['name' => 'Convênio médico', 'kind' => FinanceCategoryKind::Expense],
        ['name' => 'Celular', 'kind' => FinanceCategoryKind::Expense],
        ['name' => 'Academia', 'kind' => FinanceCategoryKind::Expense],
        ['name' => 'Futebol', 'kind' => FinanceCategoryKind::Expense],
        ['name' => 'Moradia', 'kind' => FinanceCategoryKind::Expense],
        ['name' => 'Internet', 'kind' => FinanceCategoryKind::Expense],
        ['name' => 'Assinaturas', 'kind' => FinanceCategoryKind::Expense],
        ['name' => 'Alimentação', 'kind' => FinanceCategoryKind::Expense],
        ['name' => 'Transporte', 'kind' => FinanceCategoryKind::Expense],
        ['name' => 'Outros', 'kind' => FinanceCategoryKind::Expense],
    ];

    public function ensureFor(User $user): void
    {
        foreach (self::DEFAULT_CATEGORIES as $category) {
            FinanceCategory::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'name' => $category['name'],
                ],
                [
                    'kind' => $category['kind'],
                    'is_system' => true,
                ],
            );
        }

        FinanceGoal::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'name' => 'Meta mensal',
            ],
            [
                'monthly_target_cents' => 100000,
                'is_active' => true,
            ],
        );
    }
}
