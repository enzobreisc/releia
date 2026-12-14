<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConvertSpinePhotoRequest extends FormRequest
{
    private const MAX_KILOBYTES = 20480;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'extensions:heic,heif', 'max:'.self::MAX_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => __('Escolha uma foto da lombada.'),
            'photo.file' => __('Escolha uma foto da lombada.'),
            'photo.extensions' => __('Use uma foto em HEIC ou HEIF.'),
            'photo.max' => __('A foto precisa ter no máximo 20 MB.'),
        ];
    }
}
