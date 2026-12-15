<?php

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Enums\RecommendationStatus;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Models\Recommendation;
use App\Services\Ai\Chat\ChatRole;
use App\Services\Ai\Chat\ChatTurnContext;
use App\Services\Ai\Chat\Tools\ProposeActionTool;
use App\Services\Ai\Chat\Tools\ToolArguments;

const TORTO_ARADO_ISBN = '9786580309313';

function suggestionConversation(): ChatConversation
{
    $conversation = ChatConversation::create(['title' => 'Sugestões']);
    app(ChatTurnContext::class)->start($conversation, ChatProposal::latestId());

    return $conversation;
}

/** @param list<array<string, mixed>> $books */
function findBooksResult(ChatConversation $conversation, array $books): void
{
    $conversation->entries()->create([
        'role' => ChatRole::Tool,
        'content' => json_encode(['total' => count($books), 'books' => $books, 'unavailable' => false]),
        'tool_name' => 'find_books',
    ]);
}

/** @return array<string, mixed> */
function foundBook(string $title, array $authors = ['Itamar Vieira Junior'], ?string $isbn = TORTO_ARADO_ISBN): array
{
    return ['title' => $title, 'authors' => $authors, 'year' => 2019, 'pages' => 280, 'isbn' => $isbn];
}

/** @param array<string, mixed> $arguments */
function runSaveSuggestion(array $arguments): array
{
    return app(ProposeActionTool::class)->run(new ToolArguments(['kind' => 'save_suggestion', ...$arguments]));
}

test('saving a book find_books found proposes it with the details the search returned', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [foundBook('Torto Arado')]);

    expect(runSaveSuggestion(['title' => 'Torto Arado']))->toBe([
        'status' => 'proposed',
        'say' => 'Posso salvar isso na lista de sugestões. A proposta está logo abaixo, é só confirmar.',
        'note' => 'Não afirme que algo foi gravado.',
    ]);

    expect(ChatProposal::sole())
        ->kind->toBe(ProposalKind::SaveSuggestion)
        ->status->toBe(ProposalStatus::Pending)
        ->book_id->toBeNull()
        ->title->toBe('Torto Arado')
        ->author->toBe('Itamar Vieira Junior')
        ->candidate->toBe([
            'title' => 'Torto Arado',
            'authors' => ['Itamar Vieira Junior'],
            'year' => 2019,
            'pages' => 280,
            'isbn13' => TORTO_ARADO_ISBN,
        ]);
});

test('a title find_books never returned is not proposed', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [foundBook('Torto Arado')]);

    expect(runSaveSuggestion(['title' => 'Livro Inventado']))->toBe([
        'status' => 'not_found',
        'say' => 'Não achei "Livro Inventado" entre os livros que encontrei. Peça uma busca antes.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('saving a book before any find_books search is not proposed', function () {
    suggestionConversation();

    expect(runSaveSuggestion(['title' => 'Torto Arado']))
        ->toMatchArray(['status' => 'not_found'])
        ->and(ChatProposal::count())->toBe(0);
});

test('results of find_books in another conversation are not used', function () {
    findBooksResult(ChatConversation::create(['title' => 'Outra']), [foundBook('Torto Arado')]);
    suggestionConversation();

    expect(runSaveSuggestion(['title' => 'Torto Arado']))->toMatchArray(['status' => 'not_found']);
});

test('the author tells apart two books with the same title that find_books returned', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [
        foundBook('Salvar o fogo', ['Itamar Vieira Junior'], '9786580309001'),
        foundBook('Salvar o fogo', ['Outra Autora'], '9786580309002'),
    ]);

    expect(runSaveSuggestion(['title' => 'Salvar o fogo', 'author' => 'Outra']))
        ->toMatchArray(['status' => 'proposed'])
        ->and(ChatProposal::sole()->candidate)->toMatchArray(['isbn13' => '9786580309002', 'authors' => ['Outra Autora']]);
});

test('two different books with the same title are ambiguous and listed', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [
        foundBook('Salvar o fogo', ['Itamar Vieira Junior'], '9786580309001'),
        foundBook('Salvar o fogo', ['Outra Autora'], '9786580309002'),
    ]);

    expect(runSaveSuggestion(['title' => 'Salvar o fogo']))->toMatchArray([
        'status' => 'ambiguous',
        'matches' => ['Salvar o fogo', 'Salvar o fogo'],
    ])->and(ChatProposal::count())->toBe(0);
});

test('a book that find_books returned in two searches is one candidate, from the newest search', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [foundBook('Torto Arado', ['Itamar Vieira Junior'], TORTO_ARADO_ISBN)]);
    findBooksResult($conversation, [foundBook('Torto Arado', ['Itamar Vieira Junior'], TORTO_ARADO_ISBN)]);

    expect(runSaveSuggestion(['title' => 'Torto Arado']))->toMatchArray(['status' => 'proposed']);
});

test('saving a book that is already a pending suggestion proposal waits for the first one', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [foundBook('Torto Arado')]);
    runSaveSuggestion(['title' => 'Torto Arado']);

    expect(runSaveSuggestion(['title' => 'Torto Arado']))->toBe([
        'status' => 'already_exists',
        'say' => 'Já propus isso. Aguardando a confirmação.',
    ])->and(ChatProposal::count())->toBe(1);
});

test('saving a book already in the library is reported as already there', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [foundBook('Torto Arado')]);
    Book::factory()->withAuthors(['Itamar Vieira Junior'])->create(['title' => 'Torto Arado', 'isbn_13' => TORTO_ARADO_ISBN]);

    expect(runSaveSuggestion(['title' => 'Torto Arado']))->toBe([
        'status' => 'already_exists',
        'say' => '"Torto Arado" já está na biblioteca.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('saving a book already suggested is reported as already in the suggestions', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [foundBook('Torto Arado')]);
    Recommendation::factory()->create(['title' => 'Torto Arado', 'author' => 'Itamar Vieira Junior', 'isbn_13' => TORTO_ARADO_ISBN]);

    expect(runSaveSuggestion(['title' => 'Torto Arado']))->toBe([
        'status' => 'already_exists',
        'say' => '"Torto Arado" já está nas sugestões.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('saving a book the user dismissed says so, and it is not proposed again', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [foundBook('Torto Arado')]);
    Recommendation::factory()->create([
        'title' => 'Torto Arado',
        'author' => 'Itamar Vieira Junior',
        'isbn_13' => TORTO_ARADO_ISBN,
        'status' => RecommendationStatus::Dismissed,
    ]);

    expect(runSaveSuggestion(['title' => 'Torto Arado']))->toBe([
        'status' => 'already_exists',
        'say' => '"Torto Arado" já foi descartado antes.',
    ])->and(ChatProposal::count())->toBe(0);
});

test('saving a book whose suggestion expired is refused, since an expired suggestion counts as recorded', function () {
    $conversation = suggestionConversation();
    findBooksResult($conversation, [foundBook('Torto Arado')]);
    Recommendation::factory()->create([
        'title' => 'Torto Arado',
        'author' => 'Itamar Vieira Junior',
        'isbn_13' => TORTO_ARADO_ISBN,
        'status' => RecommendationStatus::Expired,
    ]);

    expect(runSaveSuggestion(['title' => 'Torto Arado']))->toBe([
        'status' => 'already_exists',
        'say' => '"Torto Arado" já está nas sugestões.',
    ])->and(ChatProposal::count())->toBe(0);
});
