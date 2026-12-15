<?php

use App\Enums\ProposalStatus;
use App\Jobs\RunAssistantTurn;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Models\Recommendation;
use App\Services\Ai\Chat\AssistantChat;
use App\Services\Ai\Chat\AssistantTurnTracker;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ChatReply;
use App\Services\Ai\Chat\ChatTurnContext;
use App\Services\Ai\Chat\ToolCall;
use App\Services\Ai\Chat\Tools\FindBooksTool;
use App\Services\Ai\Chat\Tools\ProposeActionTool;
use App\Services\Ai\Chat\Tools\ToolRegistry;
use App\Services\ChatProposalService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ScriptedChatModel;

beforeEach(function () {
    Carbon::setTestNow('2026-12-14 10:00:00');
    $this->withoutVite();
    Http::fake([
        'openlibrary.org/search.json*' => Http::response(apiFixture('open-library/search-author-itamar-vieira.json')),
        '*' => Http::response('', 404),
    ]);
    app()->instance(ToolRegistry::class, new ToolRegistry([app(FindBooksTool::class), app(ProposeActionTool::class)]));
});

afterEach(fn () => Carbon::setTestNow());

function savingTurn(ChatConversation $conversation, string $text, ScriptedChatModel $model): void
{
    app()->instance(ChatModel::class, $model);
    app(AssistantTurnTracker::class)->start($conversation, $text);

    (new RunAssistantTurn($conversation->id, $text, ChatProposal::latestId()))->handle(
        app(AssistantChat::class),
        app(AssistantTurnTracker::class),
        app(ChatTurnContext::class),
        app(ChatProposalService::class),
    );
}

test('a book found with find_books is saved as a suggestion, confirmed, and shown on the suggestions page', function () {
    $conversation = ChatConversation::create(['title' => 'Novos livros']);

    savingTurn($conversation, 'Me indica livros do Itamar Vieira Junior', new ScriptedChatModel([
        new ChatReply('', [new ToolCall('find_books', ['author' => 'Itamar Vieira Junior'])]),
        new ChatReply('Achei Torto Arado entre os livros novos.'),
    ]));

    savingTurn($conversation, 'Salva Torto Arado nas sugestões', new ScriptedChatModel([
        new ChatReply('', [new ToolCall('propose_action', ['kind' => 'save_suggestion', 'title' => 'Torto Arado'])]),
        new ChatReply('Deixei a proposta pronta para você confirmar.'),
    ]));

    $proposal = ChatProposal::sole();
    expect($proposal)
        ->status->toBe(ProposalStatus::Pending)
        ->book_id->toBeNull()
        ->candidate->toMatchArray(['title' => 'Torto Arado', 'isbn13' => '9786580309313']);

    $this->post(route('assistant.proposals.confirm'), ['ids' => [$proposal->id]])
        ->assertSessionHas('toast.title', 'Salvo nas sugestões.');

    expect(Recommendation::sole())
        ->title->toBe('Torto Arado')
        ->reason->toBe('Sugerido pelo assistente')
        ->based_on_book_id->toBeNull();

    $this->get(route('suggestions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('suggestions', 1)
            ->where('suggestions.0.title', 'Torto Arado')
            ->where('suggestions.0.origin', 'assistant')
            ->where('suggestions.0.reason', 'Sugerido pelo assistente'));
});
