<?php

namespace App\Http\Requests;

use App\Support\InputLimits;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssistantMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['text' => ['required', 'string', 'max:'.InputLimits::CHAT_MESSAGE]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'text.required' => __('Escreva uma mensagem.'),
            'text.max' => __('A mensagem pode ter até :max caracteres.'),
        ];
    }

    public function text(): string
    {
        return $this->string('text')->toString();
    }
}
