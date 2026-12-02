<?php

namespace App\Http\Requests;

use App\Enums\CustomerStatus;
use App\Enums\VisitStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['code', 'cnpj', 'legal_name', 'trade_name', 'email'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    public function rules(): array
    {
        $customerId = $this->route('customer')?->id;

        return [
            'code' => ['nullable', 'string', 'max:80', Rule::unique('customers', 'code')->ignore($customerId)],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'cnpj' => ['nullable', 'string', 'max:32', Rule::unique('customers', 'cnpj')->ignore($customerId)],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:16'],
            'state' => ['nullable', 'string', 'max:2'],
            'city' => ['nullable', 'string', 'max:120'],
            'neighborhood' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:30'],
            'complement' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:120'],
            'seller_code' => ['nullable', 'string', 'max:20'],
            'seller_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(CustomerStatus::class)],
            'visit_status' => ['required', Rule::enum(VisitStatus::class)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $hasName = filled($this->input('legal_name')) || filled($this->input('trade_name')) || filled($this->input('code'));
            if (! $hasName) {
                $validator->errors()->add('legal_name', 'Informe razão social, nome fantasia ou código.');
            }

            $lat = $this->input('latitude');
            $lng = $this->input('longitude');
            if (($lat !== null && $lat !== '') xor ($lng !== null && $lng !== '')) {
                $validator->errors()->add('latitude', 'Latitude e longitude devem ser preenchidas juntas.');
            }
        });
    }
}
