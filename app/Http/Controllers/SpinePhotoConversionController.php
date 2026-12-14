<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConvertSpinePhotoRequest;
use App\Services\HeicConverter;
use App\Services\UnreadablePhoto;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SpinePhotoConversionController extends Controller
{
    public function __invoke(ConvertSpinePhotoRequest $request, HeicConverter $converter): Response|JsonResponse
    {
        try {
            $jpeg = $converter->toJpeg($request->file('photo'));
        } catch (UnreadablePhoto) {
            return response()->json(['message' => __('Não foi possível ler esta foto.')], 422);
        }

        return response($jpeg, 200, ['Content-Type' => 'image/jpeg']);
    }
}
