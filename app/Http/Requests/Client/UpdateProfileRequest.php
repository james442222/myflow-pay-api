<?php

namespace App\Http\Requests\Client;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nom' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('clients', 'email')->ignore($this->user()->id)],
            'telephone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'entreprise' => ['sometimes', 'nullable', 'string', 'max:255'],
            'country' => ['sometimes', 'nullable', 'string', 'max:10'],
            'currency' => ['sometimes', 'nullable', 'string', 'size:3'],
        ];
    }
}
