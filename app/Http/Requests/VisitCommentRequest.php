<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VisitCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isMember();
    }

    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'max:2000'],
        ];
    }
}