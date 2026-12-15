<?php

use App\Models\Book;
use App\Services\Ai\Chat\Tools\TitleMatcher;
use App\Services\Ai\Chat\Tools\TitleMatchKind;

test('an exact normalized title wins over titles that only contain the term', function () {
    $books = [new Book(['title' => 'Dom Casmurro']), new Book(['title' => 'Dom'])];

    $match = TitleMatcher::match('dom', $books, fn (Book $book): string => $book->title);

    expect($match->kind)->toBe(TitleMatchKind::Exact)
        ->and($match->one()?->title)->toBe('Dom');
});

test('a single title that contains the term is a unique match', function () {
    $books = [new Book(['title' => 'Torto Arado']), new Book(['title' => 'Outro livro'])];

    $match = TitleMatcher::match('torto', $books, fn (Book $book): string => $book->title);

    expect($match->kind)->toBe(TitleMatchKind::Unique)
        ->and($match->one()?->title)->toBe('Torto Arado');
});

test('several titles that contain the term are ambiguous, listed up to five', function () {
    $books = array_map(fn (int $number): Book => new Book(['title' => "Livro de teste {$number}"]), range(1, 7));

    $match = TitleMatcher::match('livro', $books, fn (Book $book): string => $book->title);

    expect($match->kind)->toBe(TitleMatchKind::Ambiguous)
        ->and($match->one())->toBeNull()
        ->and($match->records())->toHaveCount(5)
        ->and($match->records()[0]->title)->toBe('Livro de teste 1');
});

test('two exact titles are ambiguous', function () {
    $books = [new Book(['title' => 'Dom']), new Book(['title' => 'dom'])];

    $match = TitleMatcher::match('DOM', $books, fn (Book $book): string => $book->title);

    expect($match->kind)->toBe(TitleMatchKind::Ambiguous)
        ->and($match->records())->toHaveCount(2);
});

test('no title containing the term is a no match', function () {
    $books = [new Book(['title' => 'Torto Arado'])];

    $match = TitleMatcher::match('Dom', $books, fn (Book $book): string => $book->title);

    expect($match->kind)->toBe(TitleMatchKind::None)
        ->and($match->one())->toBeNull()
        ->and($match->records())->toBe([]);
});

test('accents and case do not matter when comparing titles', function () {
    $books = [new Book(['title' => 'A Ação do Tempo'])];

    $match = TitleMatcher::match('acao', $books, fn (Book $book): string => $book->title);

    expect($match->kind)->toBe(TitleMatchKind::Unique);
});

test('the accept filter narrows the exact titles before they are counted', function () {
    $first = new Book(['title' => 'Dom']);
    $second = new Book(['title' => 'Dom']);
    $books = [$first, $second];

    $match = TitleMatcher::match('Dom', $books, fn (Book $book): string => $book->title, fn (Book $book): bool => $book === $second);

    expect($match->kind)->toBe(TitleMatchKind::Exact)
        ->and($match->one())->toBe($second);
});

test('the accept filter does not fall back to contains matches when no exact title is accepted', function () {
    $books = [new Book(['title' => 'Dom']), new Book(['title' => 'Dom Casmurro'])];

    $match = TitleMatcher::match('Dom', $books, fn (Book $book): string => $book->title, fn (Book $book): bool => false);

    expect($match->kind)->toBe(TitleMatchKind::None);
});
