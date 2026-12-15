<?php

use App\Enums\Locale;
use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Http\Presenters\ChatPresenter;
use App\Jobs\RunAssistantTurn;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Models\Setting;
use App\Services\Ai\Chat\AssistantChat;
use App\Services\Ai\Chat\AssistantTurnTracker;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ChatModelAvailability;
use App\Services\Ai\Chat\ChatModelTimedOut;
use App\Services\Ai\Chat\ChatModelUnavailable;
use App\Services\Ai\Chat\ChatReply;
use App\Services\Ai\Chat\ChatRole;
use App\Services\Ai\Chat\ChatTurnContext;
use App\Services\Ai\Chat\ToolCall;
use App\Services\Ai\Chat\Tools\ProposeActionTool;
use App\Services\Ai\Chat\Tools\ToolRegistry;
use App\Services\ChatProposalService;
use Illuminate\Support\Carbon;
use Tests\Support\ScriptedChatModel;

beforeEach(fn () => Carbon::setTestNow('2026-12-14 10:00:00'));

afterEach(fn () => Carbon::setTestNow());

function bindChatModel(ScriptedChatModel $model): void
{
    app()->instance(ChatModel::class, $model);
}

function startedConversation(string $text = 'Oi'): ChatConversation
{
    $conversation = ChatConversation::create(['title' => $text]);
    app(AssistantTurnTracker::class)->start($conversation, $text);

    return $conversation;
}

function runTurn(ChatConversation $conversation, string $text = 'Oi'): void
{
    (new RunAssistantTurn($conversation->id, $text, ChatProposal::latestId()))->handle(
        app(AssistantChat::class),
        app(AssistantTurnTracker::class),
        app(ChatTurnContext::class),
        app(ChatProposalService::class),
    );
}

function proposeQueueTurn(): ToolCall
{
    app()->instance(ToolRegistry::class, new ToolRegistry([app(ProposeActionTool::class)]));
    Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);

    return new ToolCall('propose_action', ['kind' => 'add_to_queue', 'title' => 'Noites Brancas']);
}

test('a turn stores its messages and ends done with the answered outcome', function () {
    bindChatModel(new ScriptedChatModel([new ChatReply('Oi, tudo bem?')]));
    $conversation = startedConversation('Oi');

    runTurn($conversation);

    expect($conversation->entries()->pluck('content')->all())->toBe(['Oi', 'Oi, tudo bem?'])
        ->and(app(AssistantTurnTracker::class)->state($conversation))->toMatchArray([
            'status' => 'done',
            'outcome' => 'answered',
        ]);
});

test('the tools a turn calls are recorded as steps while it runs', function () {
    bindChatModel(new ScriptedChatModel([
        new ChatReply('', [new ToolCall('get_queue')]),
        new ChatReply('Você tem uma fila.'),
    ]));
    $conversation = startedConversation('Qual a fila?');

    runTurn($conversation, 'Qual a fila?');

    expect(app(AssistantTurnTracker::class)->state($conversation)['steps'])->toBe(['get_queue']);
});

test('a model that is unavailable ends done with its availability', function () {
    bindChatModel(new ScriptedChatModel([new ChatModelUnavailable(ChatModelAvailability::ServerUnreachable)]));
    $conversation = startedConversation();

    runTurn($conversation);

    expect(app(AssistantTurnTracker::class)->state($conversation))->toMatchArray([
        'status' => 'done',
        'outcome' => 'model_unavailable',
        'availability' => 'server_unreachable',
    ]);
});

test('an exception inside the job calls failed and the turn ends with the error outcome', function () {
    bindChatModel(new ScriptedChatModel([]));
    $conversation = startedConversation();

    expect(fn () => RunAssistantTurn::dispatchSync($conversation->id, 'Oi', ChatProposal::latestId()))->toThrow(RuntimeException::class);

    expect(app(AssistantTurnTracker::class)->state($conversation))->toMatchArray([
        'status' => 'done',
        'outcome' => 'error',
    ]);
});

test('a turn for a deleted conversation does nothing', function () {
    $model = new ScriptedChatModel([]);
    bindChatModel($model);

    (new RunAssistantTurn(999, 'Oi', 0))->handle(
        app(AssistantChat::class),
        app(AssistantTurnTracker::class),
        app(ChatTurnContext::class),
        app(ChatProposalService::class),
    );

    expect($model->callCount())->toBe(0)
        ->and(ChatConversation::count())->toBe(0);
});

test('a running turn left behind for more than three minutes counts as error', function () {
    bindChatModel(new ScriptedChatModel([]));
    $conversation = startedConversation();

    Carbon::setTestNow('2026-12-14 10:04:00');

    expect(app(AssistantTurnTracker::class)->state($conversation))->toMatchArray([
        'status' => 'done',
        'outcome' => 'error',
    ]);
});

test('a turn that proposes an action stores a pending proposal and the tool message forbids claiming it was saved', function () {
    Book::factory()->withAuthors(['Ana Souza'])->create(['title' => 'Noites Brancas']);
    app()->instance(ToolRegistry::class, new ToolRegistry([app(ProposeActionTool::class)]));
    bindChatModel(new ScriptedChatModel([
        new ChatReply('', [new ToolCall('propose_action', ['kind' => 'add_to_queue', 'title' => 'Noites Brancas'])]),
        new ChatReply('Deixei a proposta pronta para você confirmar.'),
    ]));
    $conversation = startedConversation('Coloca Noites Brancas na fila');

    runTurn($conversation, 'Coloca Noites Brancas na fila');

    expect(ChatProposal::sole())
        ->chat_conversation_id->toBe($conversation->id)
        ->status->toBe(ProposalStatus::Pending);

    expect($conversation->entries()->where('role', ChatRole::Tool)->value('content'))
        ->toContain('Não afirme que algo foi gravado.');
});

test('a turn answers in the stored language even though the queue worker starts in the default one', function () {
    Setting::put(Locale::SETTING, Locale::En->value);
    app()->setLocale(Locale::PtBr->value);
    $model = new ScriptedChatModel([new ChatReply('Hi there.')]);
    bindChatModel($model);
    $conversation = startedConversation('Hi');

    runTurn($conversation, 'Hi');

    expect(app()->getLocale())->toBe('en')
        ->and($model->receivedMessages[0][0]->content)->toContain('Always answer in English, short and direct.');
});

test('a turn that ends without an answer removes the proposal it made', function () {
    bindChatModel(new ScriptedChatModel([
        new ChatReply('', [proposeQueueTurn()]),
        new ChatModelTimedOut('O modelo demorou.'),
    ]));
    $conversation = startedConversation('Coloca na fila');

    runTurn($conversation, 'Coloca na fila');

    expect(app(AssistantTurnTracker::class)->state($conversation)['outcome'])->toBe('timed_out')
        ->and(ChatProposal::count())->toBe(0);
});

test('a turn that ends without an answer does not leave its proposal for a later answer', function () {
    bindChatModel(new ScriptedChatModel([
        new ChatReply('', [proposeQueueTurn()]),
        new ChatModelTimedOut('O modelo demorou.'),
        new ChatReply('Pronto, o que mais?'),
    ]));
    $conversation = startedConversation('Coloca na fila');
    runTurn($conversation, 'Coloca na fila');
    app(AssistantTurnTracker::class)->start($conversation, 'Oi');

    runTurn($conversation, 'Oi');

    $messages = ChatPresenter::messages($conversation->entries()->orderBy('id')->get(), ChatProposal::all());
    expect(end($messages)['text'])->toBe('Pronto, o que mais?')
        ->and(end($messages)['proposals'])->toBe([]);
});

test('a turn that answers keeps the proposal it made pending', function () {
    bindChatModel(new ScriptedChatModel([
        new ChatReply('', [proposeQueueTurn()]),
        new ChatReply('Deixei a proposta pronta para você confirmar.'),
    ]));
    $conversation = startedConversation('Coloca na fila');

    runTurn($conversation, 'Coloca na fila');

    expect(ChatProposal::sole()->status)->toBe(ProposalStatus::Pending);
});

test('a failed turn removes the pending proposals it made and keeps the older ones', function () {
    $conversation = ChatConversation::create(['title' => 'Compras']);
    $proposal = fn (): ChatProposal => ChatProposal::create([
        'chat_conversation_id' => $conversation->id,
        'kind' => ProposalKind::AddToShopping,
        'title' => 'Os Demônios',
    ]);
    $older = $proposal();
    $latestProposalId = ChatProposal::latestId();
    $proposal();

    (new RunAssistantTurn($conversation->id, 'Oi', $latestProposalId))->failed(new RuntimeException('O worker caiu.'));

    expect(ChatProposal::query()->pluck('id')->all())->toBe([$older->id]);
});
