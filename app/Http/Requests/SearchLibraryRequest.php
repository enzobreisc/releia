<?php

namespace App\Http\Requests;

use App\Support\InputLimits;
use Illuminate\Foundation\Http\FormRequest;

class SearchLibraryRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:'.InputLimits::SEARCH_QUERY],
        ];
    }

    public function searchQuery(): string
    {
        return (string) $this->validated('q');
    }
}
