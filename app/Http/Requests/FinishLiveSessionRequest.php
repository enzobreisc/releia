<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FinishLiveSessionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'finish_book' => ['sometimes', 'boolean'],
            'minutes' => ['nullable', 'integer', 'between:1,1440'],
            'pages_read' => ['nullable', 'integer', 'between:1,20000'],
        ];
    }
}
