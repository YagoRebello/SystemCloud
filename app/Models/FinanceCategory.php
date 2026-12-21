<?php

namespace App\Models;

use App\Enums\FinanceCategoryKind;
use App\Models\Concerns\BelongsToFinanceUser;
use Database\Factories\FinanceCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'name',
    'kind',
    'is_system',
])]
class FinanceCategory extends Model
{
    /** @use HasFactory<FinanceCategoryFactory> */
    use BelongsToFinanceUser, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'kind' => FinanceCategoryKind::class,
            'is_system' => 'boolean',
        ];
    }
}
