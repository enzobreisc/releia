<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSpineRequest extends FormRequest
{
    private const MAX_KILOBYTES = 3072;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => __('Escolha uma foto da lombada.'),
            'image.file' => __('Escolha uma foto da lombada.'),
            'image.mimes' => __('Use uma foto em JPG, PNG ou WebP.'),
            'image.max' => __('A foto precisa ter no máximo 3 MB.'),
        ];
    }
}
