<?php

namespace App\Http\Controllers;

use App\Enums\AssistantQuality;
use App\Enums\Locale;
use App\Http\Requests\UpdateSettingsRequest;
use App\Services\Ai\Chat\AssistantModelChoice;
use App\Services\Ai\Chat\ChatModel;
use App\Services\BookLookup\GoogleBooksKey;
use App\Services\GoalService;
use App\Services\LocaleService;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(
        private readonly GoalService $goals,
        private readonly GoogleBooksKey $googleBooksKey,
        private readonly AssistantModelChoice $assistantModelChoice,
        private readonly ChatModel $chatModel,
    ) {}

    public function show(): Response
    {
        return Inertia::render('settings', [
            'locales' => Locale::options(),
            'goals' => [
                'yearly' => $this->goals->yearly(),
                'daily' => $this->goals->daily(),
            ],
            'google_books_key' => [
                'saved_ending' => $this->googleBooksKey->savedEnding(),
                'has_environment_key' => $this->googleBooksKey->fromEnvironment() !== null,
            ],
            'assistant_quality' => $this->assistantQuality(),
            'assistant_model_availability' => Inertia::defer(fn () => $this->chatModel->availability()->value),
        ]);
    }

    public function update(UpdateSettingsRequest $request, GoalService $goals, LocaleService $locales): RedirectResponse
    {
        $goals->save($request->yearlyGoal(), $request->dailyGoal());
        $locales->change(Locale::from($request->string('locale')->toString()));

        Toast::success(__('Ajustes salvos'));

        return back();
    }

    /** @return array{value: string, options: list<array{value: string, label: string, description: string, model: string}>, model: string, pull_command: string} */
    private function assistantQuality(): array
    {
        return [
            'value' => $this->assistantModelChoice->quality()->value,
            'options' => AssistantQuality::options(),
            'model' => $this->assistantModelChoice->modelName(),
            'pull_command' => $this->assistantModelChoice->pullCommand(),
        ];
    }
}
