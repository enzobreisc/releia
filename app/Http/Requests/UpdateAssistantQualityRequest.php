<?php

namespace App\Http\Requests;

use App\Enums\AssistantQuality;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssistantQualityRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'quality' => ['required', Rule::enum(AssistantQuality::class)],
        ];
    }

    public function quality(): AssistantQuality
    {
        return AssistantQuality::from($this->string('quality')->toString());
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quality.required' => __('Escolha uma qualidade.'),
            'quality.enum' => __('Escolha uma qualidade da lista.'),
        ];
    }
}
