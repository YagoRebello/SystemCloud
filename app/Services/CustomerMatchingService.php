<?php

namespace App\Services;

use App\Models\Customer;
use App\Support\CustomerCode;
use Illuminate\Support\Collection;

class CustomerMatchingService
{
    /**
     * @param  list<array<string, mixed>>  $points
     * @return list<array<string, mixed>>
     */
    public function suggest(array $points): array
    {
        $customers = Customer::query()->get();

        return array_map(fn (array $point) => $this->annotate($point, $customers), $points);
    }

    /**
     * @param  Collection<int, Customer>  $customers
     */
    public function annotate(array $point, Collection $customers): array
    {
        $code = $this->extractCode($point['name'] ?? '', $point['description'] ?? '');
        $exact = null;

        if ($code) {
            $exact = $customers->first(fn (Customer $customer) => CustomerCode::matches($customer->code, $code));
        }

        if ($exact) {
            $point['suggested_customer_id'] = $exact->id;
            $point['suggested_customer_name'] = $exact->displayName();
            $point['match_confidence'] = 'exact_code';
            $point['match_reason'] = 'Código '.$code.' encontrado no ponto e no cadastro.';
            $point['auto_link'] = true;

            return $point;
        }

        $best = null;
        $bestScore = 0;
        $pointName = ColumnMapper::normalize((string) ($point['name'] ?? ''));

        foreach ($customers as $customer) {
            $names = array_filter([
                $customer->trade_name,
                $customer->legal_name,
                $customer->code,
            ]);

            foreach ($names as $name) {
                similar_text($pointName, ColumnMapper::normalize($name), $percent);
                if ($percent > $bestScore) {
                    $bestScore = $percent;
                    $best = $customer;
                }
            }
        }

        $threshold = (float) config('systemcloud.name_match_threshold', 82);

        if ($best && $bestScore >= $threshold) {
            $point['suggested_customer_id'] = $best->id;
            $point['suggested_customer_name'] = $best->displayName();
            $point['match_confidence'] = 'probable_name';
            $point['match_reason'] = 'Nome semelhante ('.number_format($bestScore, 0).'%). Confirme antes de vincular.';
            $point['auto_link'] = false;

            return $point;
        }

        $point['suggested_customer_id'] = null;
        $point['suggested_customer_name'] = null;
        $point['match_confidence'] = 'none';
        $point['match_reason'] = 'Sem correspondência segura.';
        $point['auto_link'] = false;

        return $point;
    }

    public function extractCode(string $name, string $description): ?string
    {
        $haystack = $name.' '.$description;

        if (preg_match('/(?:cod(?:igo)?|c[oó]d)\s*[:#-]?\s*([A-Za-z0-9.\-\/]+)/iu', $haystack, $matches)) {
            return trim($matches[1]);
        }

        if (preg_match('/^\s*([A-Za-z0-9.\-\/]{2,20})\s*[-–|]/u', $name, $matches)) {
            return trim($matches[1]);
        }

        if (preg_match('/^\s*([0-9]{3,12})\s*$/', trim($name), $matches)) {
            return $matches[1];
        }

        return null;
    }
}
