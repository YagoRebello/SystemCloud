<?php

namespace App\Http\Requests;

use App\Enums\VisitStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'visited_at' => ['required', 'date'],
            'status' => ['required', Rule::enum(VisitStatus::class)],
            'attended_by' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'skip_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $status = $this->input('status');
            if (in_array($status, [VisitStatus::NotVisited->value], true) && blank($this->input('skip_reason'))) {
                $validator->errors()->add('skip_reason', 'Informe o motivo quando a visita não for realizada.');
            }
        });
    }
}
