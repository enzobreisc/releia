<?php

namespace App\Http\Requests;

use App\Support\InputLimits;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:'.InputLimits::NAME],
            'bio' => ['nullable', 'string', 'max:'.InputLimits::BIO],
        ];
    }
}
