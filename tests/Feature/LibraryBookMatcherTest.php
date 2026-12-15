<?php

use App\Services\Ai\Chat\Tools\LibraryBookMatcher;
use App\Services\Ai\Chat\Tools\TitleMatch;
use App\Services\Ai\Chat\Tools\TitleMatchKind;

function matchLibraryBook(string $title, ?string $author = null): TitleMatch
{
    return app(LibraryBookMatcher::class)->match($title, $author);
}

test('an exact title finds the library book', function () {
    ratedBook('Dom Casmurro', 'Machado de Assis', 5);

    $match = matchLibraryBook('dom casmurro');

    expect($match->kind)->toBe(TitleMatchKind::Exact)
        ->and($match->one()->title)->toBe('Dom Casmurro');
});

test('a partial title finds the library book', function () {
    ratedBook('Dom Casmurro', 'Machado de Assis', 5);

    $match = matchLibraryBook('casmurro');

    expect($match->kind)->toBe(TitleMatchKind::Unique)
        ->and($match->one()->title)->toBe('Dom Casmurro');
});

test('an author part tells apart two books with the same title', function () {
    ratedBook('Dom Casmurro', 'Machado de Assis', 5);
    ratedBook('Dom Casmurro', 'Autora Diferente', 3);

    $match = matchLibraryBook('Dom Casmurro', 'machado');

    expect($match->kind)->toBe(TitleMatchKind::Exact)
        ->and($match->one()->authors->pluck('name')->all())->toBe(['Machado de Assis']);
});

test('an unknown title matches no library book', function () {
    ratedBook('Dom Casmurro', 'Machado de Assis', 5);

    expect(matchLibraryBook('Iracema')->kind)->toBe(TitleMatchKind::None);
});

test('two books with the same title and no author are ambiguous', function () {
    ratedBook('Dom Casmurro', 'Machado de Assis', 5);
    ratedBook('Dom Casmurro', 'Autora Diferente', 3);

    $match = matchLibraryBook('Dom Casmurro');

    expect($match->kind)->toBe(TitleMatchKind::Ambiguous)
        ->and($match->one())->toBeNull();
});
