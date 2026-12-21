<?php

namespace App\Http\Requests;

use App\Models\Book;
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
        return [
            'text' => ['required', 'string', 'max:'.InputLimits::CHAT_MESSAGE],
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
        ];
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

    public function book(): ?Book
    {
        return $this->filled('book_id') ? Book::find($this->integer('book_id')) : null;
    }

    public function text(): string
    {
        return $this->string('text')->toString();
    }
}
