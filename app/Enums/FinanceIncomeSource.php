<?php

namespace App\Enums;

enum FinanceIncomeSource: string
{
    case Salary = 'salary';
    case SalaryAdvance = 'salary_advance';
    case FamilyHelp = 'family_help';
    case Gift = 'gift';
    case ExtraWork = 'extra_work';
    case Reimbursement = 'reimbursement';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Salary => 'Salário',
            self::SalaryAdvance => 'Adiantamento salarial',
            self::FamilyHelp => 'Ajuda familiar',
            self::Gift => 'Presente',
            self::ExtraWork => 'Trabalho extra',
            self::Reimbursement => 'Reembolso',
            self::Other => 'Outra receita',
        };
    }
}
