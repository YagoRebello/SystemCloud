<?php

namespace App\Services;

use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Support\CustomerCode;
use App\Support\SaoPauloZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RouteCustomerQuery
{
    /**
     * Clientes elegíveis para planejamento de rota (com endereço no cadastro; GPS opcional).
     *
     * @return Collection<int, Customer>
     */
    public function forSelection(Request $request): Collection
    {
        $customers = $this->baseQuery($request)
            ->where(function (Builder $inner) {
                $inner->whereNotNull('address')
                    ->orWhereNotNull('zip_code')
                    ->orWhereNotNull('city');
            })
            ->orderByRaw('COALESCE(trade_name, legal_name, code)')
            ->get();

        if ($request->filled('region')) {
            $zone = $request->string('region')->toString();
            $customers = $customers->filter(
                fn (Customer $customer) => SaoPauloZone::customerMatchesZone($customer, $zone)
            );
        }

        return $customers->values();
    }

    /**
     * @return Builder<Customer>
     */
    private function baseQuery(Request $request): Builder
    {
        $code = $request->filled('code')
            ? CustomerCode::normalize($request->string('code')->toString())
            : null;

        return Customer::query()
            ->when($request->boolean('pending_only', false), fn ($query) => $query->where('visit_status', VisitStatus::Pending))
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->string('city')))
            ->when($request->filled('neighborhood'), fn ($query) => $query->where('neighborhood', $request->string('neighborhood')))
            ->when($request->filled('zip_code'), fn ($query) => $query->zipMatches($request->string('zip_code')->toString()))
            ->search($request->string('q')->trim()->toString())
            ->when($code, fn ($query) => $query->where('code', $code));
    }
}