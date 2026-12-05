<?php

namespace App\Http\Requests;

use App\Enums\Locale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use ValidatesGoals;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:'.InputLimits::NAME],
            'bio' => ['nullable', 'string', 'max:'.InputLimits::BIO],
            'locale' => ['required', Rule::enum(Locale::class)],
            ...$this->goalRules(yearlyRequired: false),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->goalMessages(),
            'locale.required' => __('Escolha um idioma.'),
            'locale.enum' => __('Escolha um idioma da lista.'),
        ];
    }
}
