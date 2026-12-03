<?php

namespace App\Http\Requests;

use App\Enums\VisitStatus;
use App\Support\VisitCustomerFields;
use App\Support\VisitMarketShares;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $customer = (array) $this->input('customer', []);
        foreach (['code', 'cnpj', 'legal_name', 'trade_name', 'email'] as $field) {
            if (($customer[$field] ?? null) === '') {
                $customer[$field] = null;
            }
        }
        $this->merge(['customer' => $customer]);

        if ($this->filled('visited_at')) {
            $raw = trim((string) $this->input('visited_at'));

            try {
                if (str_contains($raw, 'T')) {
                    $timezone = $this->string('client_timezone')->toString() ?: 'America/Sao_Paulo';
                    $local = Carbon::parse($raw, $timezone);
                    $this->merge(['visited_at' => $local->utc()->format('Y-m-d H:i:s')]);
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}/', $raw)) {
                    $utc = Carbon::parse($raw, 'UTC');
                    $this->merge(['visited_at' => $utc->format('Y-m-d H:i:s')]);
                }
            } catch (\Throwable) {
                // validation will fail on invalid date
            }
        }
    }

    public function rules(): array
    {
        $customerId = $this->integer('customer_id') ?: null;

        $customerRules = [
            'customer_id' => ['required', 'exists:customers,id'],
            'visited_at' => ['required', 'date'],
            'status' => ['required', Rule::enum(VisitStatus::class)],
            'attended_by' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'skip_reason' => ['nullable', 'string', 'max:255'],
            'client_timezone' => ['nullable', 'string', 'max:64'],
        ];

        foreach (VisitCustomerFields::ATTRIBUTES as $field) {
            $customerRules["customer.{$field}"] = match ($field) {
                'code' => ['nullable', 'string', 'max:80', Rule::unique('customers', 'code')->ignore($customerId)],
                'cnpj' => ['nullable', 'string', 'max:32', Rule::unique('customers', 'cnpj')->ignore($customerId)],
                'email' => ['nullable', 'email', 'max:255'],
                'latitude', 'longitude' => ['nullable', 'numeric'],
                default => ['nullable', 'string', 'max:255'],
            };
        }

        foreach (VisitMarketShares::EXHAUST_KEYS as $key) {
            $customerRules["exhaust_shares.{$key}"] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        foreach (VisitMarketShares::CATALYST_KEYS as $key) {
            $customerRules["catalyst_shares.{$key}"] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        return $customerRules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $status = $this->input('status');
            if (in_array($status, [VisitStatus::NotVisited->value], true) && blank($this->input('skip_reason'))) {
                $validator->errors()->add('skip_reason', 'Informe o motivo quando a visita não for realizada.');
            }

            $customer = (array) $this->input('customer', []);
            $hasName = filled($customer['legal_name'] ?? null)
                || filled($customer['trade_name'] ?? null)
                || filled($customer['code'] ?? null);
            if (! $hasName) {
                $validator->errors()->add('customer.legal_name', 'Informe razão social, nome fantasia ou código.');
            }

            $lat = $customer['latitude'] ?? null;
            $lng = $customer['longitude'] ?? null;
            if (($lat !== null && $lat !== '') xor ($lng !== null && $lng !== '')) {
                $validator->errors()->add('customer.latitude', 'Latitude e longitude devem ser preenchidas juntas.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function customerAttributes(): array
    {
        return collect((array) $this->input('customer', []))
            ->only(VisitCustomerFields::ATTRIBUTES)
            ->all();
    }
}