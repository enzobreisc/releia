<?php

use App\Enums\RecommendationOrigin;
use App\Enums\RecommendationStatus;
use App\Http\Presenters\RecommendationPresenter;
use App\Models\Book;
use App\Models\Recommendation;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->withoutVite());

test('a suggestion of the same author as the book it is based on shows that it shares the author', function () {
    $book = ratedBook('Torto Arado', 'Itamar Vieira Junior', 5);
    $recommendation = Recommendation::factory()->create([
        'title' => 'Salvar o fogo',
        'author' => 'Itamar Vieira Junior',
        'based_on_book_id' => $book->id,
    ]);

    expect(RecommendationPresenter::card($recommendation->load('basedOn.authors')))
        ->toMatchArray(['origin' => 'same_author', 'based_on' => 'Torto Arado']);
});

test('a suggestion based on a book by another author has no origin label', function () {
    $book = ratedBook('Torto Arado', 'Itamar Vieira Junior', 5);
    $recommendation = Recommendation::factory()->create([
        'title' => 'Outro livro',
        'author' => 'Outra Autora',
        'based_on_book_id' => $book->id,
    ]);

    expect(RecommendationPresenter::card($recommendation->load('basedOn.authors')))
        ->toMatchArray(['origin' => null]);
});

test('a suggestion with no book it is based on and no stored origin has no origin label', function () {
    $recommendation = Recommendation::factory()->create([
        'title' => 'Torto Arado',
        'author' => 'Itamar Vieira Junior',
        'based_on_book_id' => null,
    ]);

    expect(RecommendationPresenter::card($recommendation))
        ->toMatchArray(['origin' => null, 'based_on' => null, 'reason' => $recommendation->reason]);
});

test('a suggestion saved by the assistant is labelled as from the assistant', function () {
    $recommendation = Recommendation::factory()->create([
        'title' => 'Torto Arado',
        'author' => 'Itamar Vieira Junior',
        'based_on_book_id' => null,
        'origin' => RecommendationOrigin::Assistant,
    ]);

    expect(RecommendationPresenter::card($recommendation))
        ->toMatchArray(['origin' => 'assistant']);
});

test('a suggestion saved by the assistant is labelled from the assistant even when based on a book of the same author', function () {
    $book = ratedBook('Torto Arado', 'Itamar Vieira Junior', 5);
    $recommendation = Recommendation::factory()->create([
        'title' => 'Salvar o fogo',
        'author' => 'Itamar Vieira Junior',
        'based_on_book_id' => $book->id,
        'origin' => RecommendationOrigin::Assistant,
    ]);

    expect(RecommendationPresenter::card($recommendation->load('basedOn.authors')))
        ->toMatchArray(['origin' => 'assistant']);
});

test('the suggestions page lists the pending suggestions with their origin and stored reason', function () {
    $saved = Recommendation::factory()->create([
        'title' => 'Torto Arado',
        'author' => 'Itamar Vieira Junior',
        'reason' => 'Sugerido pelo assistente',
        'based_on_book_id' => null,
        'origin' => RecommendationOrigin::Assistant,
    ]);
    Recommendation::factory()->create(['status' => RecommendationStatus::Dismissed, 'based_on_book_id' => null]);

    $this->get(route('suggestions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('suggestions', 1)
            ->where('suggestions.0.id', $saved->id)
            ->where('suggestions.0.title', 'Torto Arado')
            ->where('suggestions.0.origin', 'assistant')
            ->where('suggestions.0.reason', 'Sugerido pelo assistente'));
});

test('the suggestions page marks a suggestion of the author it is based on as the same author', function () {
    $book = Book::factory()->withAuthors(['Itamar Vieira Junior'])->create(['title' => 'Torto Arado']);
    Recommendation::factory()->create([
        'title' => 'Salvar o fogo',
        'author' => 'Itamar Vieira Junior',
        'based_on_book_id' => $book->id,
    ]);

    $this->get(route('suggestions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('suggestions.0.origin', 'same_author')
            ->where('suggestions.0.based_on', 'Torto Arado'));
});
