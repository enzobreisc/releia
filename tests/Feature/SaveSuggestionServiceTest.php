<?php

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Enums\RecommendationOrigin;
use App\Enums\RecommendationStatus;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Models\Recommendation;
use App\Services\ChatProposalService;
use Illuminate\Support\Facades\Http;

const SAVED_ISBN = '9786580309313';

/** Covers are looked up over the network: each test decides what they answer, so none is reached by accident. */
function coversMissing(): void
{
    Http::fake(['*' => Http::response('', 404)]);
}

function savedSuggestionProposal(?string $isbn = SAVED_ISBN): ChatProposal
{
    return ChatProposal::create([
        'chat_conversation_id' => ChatConversation::create(['title' => 'Sugestões'])->id,
        'kind' => ProposalKind::SaveSuggestion,
        'title' => 'Torto Arado',
        'author' => 'Itamar Vieira Junior',
        'candidate' => [
            'title' => 'Torto Arado',
            'authors' => ['Itamar Vieira Junior'],
            'year' => 2019,
            'pages' => 280,
            'isbn13' => $isbn,
        ],
    ]);
}

function confirmSavedSuggestion(ChatProposal $proposal): void
{
    app(ChatProposalService::class)->confirm($proposal);
}

test('confirming a saved suggestion creates one new suggestion from the assistant with the book details', function () {
    coversMissing();
    $proposal = savedSuggestionProposal();

    confirmSavedSuggestion($proposal);

    $recommendation = Recommendation::sole();
    expect($recommendation)
        ->title->toBe('Torto Arado')
        ->author->toBe('Itamar Vieira Junior')
        ->isbn_13->toBe(SAVED_ISBN)
        ->pages->toBe(280)
        ->reason->toBe('Sugerido pelo assistente')
        ->based_on_book_id->toBeNull()
        ->origin->toBe(RecommendationOrigin::Assistant)
        ->status->toBe(RecommendationStatus::New)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['recommendation_id' => $recommendation->id]);
});

test('confirming a saved suggestion twice writes once', function () {
    coversMissing();
    $proposal = savedSuggestionProposal();

    confirmSavedSuggestion($proposal);
    confirmSavedSuggestion($proposal);

    expect(Recommendation::count())->toBe(1);
});

test('confirming a saved suggestion for a book already suggested reuses that suggestion', function () {
    coversMissing();
    $existing = Recommendation::factory()->create([
        'title' => 'Torto Arado',
        'author' => 'Itamar Vieira Junior',
        'isbn_13' => SAVED_ISBN,
        'based_on_book_id' => null,
    ]);
    $proposal = savedSuggestionProposal();

    confirmSavedSuggestion($proposal);

    expect(Recommendation::count())->toBe(1)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['recommendation_id' => $existing->id]);
});

test('a dismissed suggestion never comes back when its book is confirmed for saving', function () {
    coversMissing();
    $dismissed = Recommendation::factory()->create([
        'title' => 'Torto Arado',
        'author' => 'Itamar Vieira Junior',
        'isbn_13' => SAVED_ISBN,
        'based_on_book_id' => null,
        'status' => RecommendationStatus::Dismissed,
    ]);
    $proposal = savedSuggestionProposal();

    confirmSavedSuggestion($proposal);

    expect(Recommendation::count())->toBe(1)
        ->and($dismissed->refresh()->status)->toBe(RecommendationStatus::Dismissed)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Confirmed)
        ->result->toBe(['recommendation_id' => $dismissed->id]);
});

test('confirming a saved suggestion whose book joined the library meanwhile discards it', function () {
    coversMissing();
    Book::factory()->withAuthors(['Itamar Vieira Junior'])->create(['title' => 'Torto Arado', 'isbn_13' => SAVED_ISBN]);
    $proposal = savedSuggestionProposal();

    confirmSavedSuggestion($proposal);

    expect(Recommendation::count())->toBe(0)
        ->and($proposal->refresh())
        ->status->toBe(ProposalStatus::Discarded)
        ->result->toBe(['reason' => ChatProposalService::REASON_NO_LONGER_APPLICABLE]);
});

test('the cover of a saved suggestion is looked up by its ISBN, as for the other suggestions', function () {
    Http::fake(['covers.openlibrary.org/*' => Http::response(str_repeat('x', 2048), 200, ['Content-Type' => 'image/jpeg']), '*' => Http::response('', 404)]);

    confirmSavedSuggestion(savedSuggestionProposal());

    expect(Recommendation::sole()->cover_url)->toBe('https://covers.openlibrary.org/b/isbn/'.SAVED_ISBN.'-L.jpg');
});

test('a saved suggestion without an ISBN has no cover to look up', function () {
    Http::fake();
    confirmSavedSuggestion(savedSuggestionProposal(isbn: null));

    expect(Recommendation::sole())->cover_url->toBeNull()->isbn_13->toBeNull();
    Http::assertNothingSent();
});
