<?php

namespace App\Http\Controllers;

use App\Http\Presenters\ChatPresenter;
use App\Http\Requests\StoreAssistantMessageRequest;
use App\Jobs\RunAssistantTurn;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Services\Ai\Chat\AssistantTurnTracker;
use App\Services\Ai\Chat\ChatModel;
use App\Services\ChatConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AssistantController extends Controller
{
    public function __construct(
        private readonly ChatConversationService $conversations,
        private readonly AssistantTurnTracker $tracker,
        private readonly ChatModel $model,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('assistant', [
            'book' => ChatPresenter::openBook($request->filled('book') ? Book::find($request->integer('book')) : null),
            'conversations' => $this->recentCards(),
            'modelAvailability' => Inertia::defer(fn () => $this->model->availability()->value),
            'model' => config()->string('services.ollama.chat_model'),
        ]);
    }

    public function show(ChatConversation $conversation): Response
    {
        return Inertia::render('assistant-conversation', [
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'book' => ChatPresenter::openBook($conversation->book),
            ],
            'messages' => ChatPresenter::messages($conversation->entries, $conversation->proposals),
            'conversations' => $this->recentCards(),
            'turn' => ChatPresenter::turn($this->tracker->state($conversation)),
            'modelAvailability' => Inertia::defer(fn () => $this->model->availability()->value),
            'model' => config()->string('services.ollama.chat_model'),
        ]);
    }

    public function store(StoreAssistantMessageRequest $request): RedirectResponse
    {
        $conversation = $this->conversations->start($request->text(), $request->book());

        $this->startTurn($conversation, $request->text());

        return to_route('assistant.show', $conversation);
    }

    public function send(StoreAssistantMessageRequest $request, ChatConversation $conversation): RedirectResponse
    {
        if ($this->tracker->isRunning($conversation)) {
            throw ValidationException::withMessages(['text' => __('Aguarde a resposta anterior.')]);
        }

        $this->startTurn($conversation, $request->text());

        return to_route('assistant.show', $conversation);
    }

    public function turn(ChatConversation $conversation): JsonResponse
    {
        return response()->json(ChatPresenter::turn($this->tracker->state($conversation)));
    }

    public function forgetBook(ChatConversation $conversation): RedirectResponse
    {
        $this->conversations->forgetBook($conversation);

        return to_route('assistant.show', $conversation);
    }

    public function destroy(ChatConversation $conversation): RedirectResponse
    {
        $this->conversations->delete($conversation);
        $this->tracker->clear($conversation);

        return to_route('assistant.index');
    }

    private function startTurn(ChatConversation $conversation, string $text): void
    {
        $this->tracker->start($conversation, $text);

        RunAssistantTurn::dispatch($conversation->id, $text, ChatProposal::latestId());
    }

    /** @return array<int, array<string, mixed>> */
    private function recentCards(): array
    {
        return $this->conversations->recent()
            ->map(ChatPresenter::conversationCard(...))
            ->values()
            ->all();
    }
}
