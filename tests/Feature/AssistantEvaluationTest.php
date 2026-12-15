<?php

use App\Models\Book;
use App\Services\Ai\Chat\AgentOutcome;
use App\Services\Ai\Chat\ChatAgent;
use App\Services\Ai\Chat\ChatReply;
use App\Services\Ai\Chat\ConversationWindow;
use App\Services\Ai\Chat\Evaluation\AssistantEvaluator;
use App\Services\Ai\Chat\Evaluation\EvaluationCase;
use App\Services\Ai\Chat\Evaluation\EvaluationResult;
use App\Services\Ai\Chat\ToolCall;
use App\Services\Ai\Chat\Tools\ToolRegistry;
use Illuminate\Support\Facades\Http;
use Tests\Support\ScriptedChatModel;

function evaluationResult(EvaluationCase $case, array $toolsUsed, string $answer, AgentOutcome $outcome = AgentOutcome::Answered): EvaluationResult
{
    return new EvaluationResult($case, $outcome, $toolsUsed, $answer, 1.0);
}

test('a case passes when the tool and the answer are accepted', function () {
    $case = new EvaluationCase('Quantas páginas tem Duna?', ['search_library'], ['688']);

    expect(evaluationResult($case, ['search_library'], 'Duna tem 688 páginas.')->isPassing())->toBeTrue();
});

test('any accepted tool is enough and the answer match ignores case', function () {
    $case = new EvaluationCase('Pergunta', ['reading_stats', 'reading_timeline'], ['Ficção']);

    expect(evaluationResult($case, ['reading_timeline'], 'sua preferência é ficção')->isPassing())->toBeTrue();
});

test('a case without accepted tools fails when the assistant calls one', function () {
    $case = new EvaluationCase('Qual a capital da França?', [], ['Só posso ajudar']);

    expect(evaluationResult($case, ['find_books'], 'Só posso ajudar com livros')->isToolChoiceRight())->toBeFalse()
        ->and(evaluationResult($case, [], 'Paris')->isAnswerRight())->toBeFalse();
});

test('a case fails when the assistant did not answer', function () {
    $case = new EvaluationCase('Pergunta', ['search_library']);

    expect(evaluationResult($case, ['search_library'], '', AgentOutcome::NoAnswer)->isPassing())->toBeFalse();
});

test('the evaluator runs the question through the agent and keeps the tools used', function () {
    Book::factory()->withAuthors(['Autor'])->create(['title' => 'Duna', 'pages' => 688]);
    $model = new ScriptedChatModel([
        new ChatReply('', [new ToolCall('search_library', ['title' => 'Duna'])]),
        new ChatReply('Duna tem 688 páginas.'),
    ]);
    $evaluator = new AssistantEvaluator(new ChatAgent($model, app(ToolRegistry::class), new ConversationWindow));

    $result = $evaluator->evaluate(new EvaluationCase('Quantas páginas tem Duna?', ['search_library'], ['688']));

    expect($result->toolsUsed)->toBe(['search_library'])
        ->and($result->isPassing())->toBeTrue();
});

test('the evaluator asks the earlier questions first in the same conversation', function () {
    $model = new ScriptedChatModel([new ChatReply('Duna tem 688 páginas.'), new ChatReply('O Hobbit tem 310.')]);
    $evaluator = new AssistantEvaluator(new ChatAgent($model, app(ToolRegistry::class), new ConversationWindow));

    $result = $evaluator->evaluate(new EvaluationCase('E o Hobbit?', [], ['310'], ['Quantas páginas tem Duna?']));

    $lastRequest = array_map(fn ($message) => $message->content, $model->receivedMessages[1]);
    expect($lastRequest)->toContain('Quantas páginas tem Duna?', 'Duna tem 688 páginas.', 'E o Hobbit?')
        ->and($result->isPassing())->toBeTrue();
});

test('the evaluate command runs the questions on a throwaway library and leaves the real one untouched', function () {
    Http::fake(['*/api/chat' => Http::response(['message' => ['role' => 'assistant', 'content' => 'Só posso ajudar com livros e leitura.']])]);
    $booksBefore = Book::count();

    $this->artisan('releia:evaluate-assistant', ['--filter' => 'capital da França', '--model' => 'modelo-teste'])
        ->expectsOutputToContain('Modelo: modelo-teste')
        ->expectsOutputToContain('1/1 passaram.')
        ->assertSuccessful();

    expect(Book::count())->toBe($booksBefore);
    Http::assertSent(fn ($request) => $request['model'] === 'modelo-teste');
});

test('the evaluate command warns when no question matches the filter', function () {
    $this->artisan('releia:evaluate-assistant', ['--filter' => 'pergunta que não existe'])
        ->expectsOutputToContain('Nenhuma pergunta corresponde ao filtro.')
        ->assertFailed();
});

test('the evaluate command measures a copy of a given database without changing it', function () {
    Http::fake(['*/api/chat' => Http::response(['message' => ['role' => 'assistant', 'content' => 'Só posso ajudar com livros e leitura.']])]);
    $source = tempnam(sys_get_temp_dir(), 'library-');
    (new PDO('sqlite:'.$source))->exec('CREATE TABLE marker (id INTEGER)');
    $contents = file_get_contents($source);

    $this->artisan('releia:evaluate-assistant', ['--filter' => 'capital da França', '--database' => $source])
        ->expectsOutputToContain('Ferramenta certa em 1/1')
        ->doesntExpectOutputToContain('passaram')
        ->assertSuccessful();

    expect(file_get_contents($source))->toBe($contents);
    unlink($source);
});

test('the evaluate command refuses a database that does not exist', function () {
    $this->artisan('releia:evaluate-assistant', ['--database' => '/nao/existe.sqlite'])
        ->expectsOutputToContain('Banco não encontrado.')
        ->assertFailed();
});
