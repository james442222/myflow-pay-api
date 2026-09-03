<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class OnboardingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'telephone' => ['required', 'string', 'max:20'],
            'entreprise' => ['nullable', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:10'],
            'currency' => ['required', 'string', 'size:3'],
            'discovery_source' => ['nullable', 'string', 'max:255'],
        ];
    }
}
