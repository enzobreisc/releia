<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAssistantQualityRequest;
use App\Services\Ai\Chat\AssistantModelChoice;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;

class AssistantQualityController extends Controller
{
    public function update(UpdateAssistantQualityRequest $request, AssistantModelChoice $choice): RedirectResponse
    {
        $choice->save($request->quality());

        Toast::success(__('Qualidade do Assistente salva'));

        return back();
    }
}
