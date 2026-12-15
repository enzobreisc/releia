<?php

use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Services\Ai\Chat\Taste\TasteProfileBuilder;

test('genres and authors are keyed by their normalized names so spellings merge', function () {
    Book::factory()->withAuthors(['Clarice Lispector'])->create(['genre' => 'Ficção'])
        ->readings()->create(['status' => ReadingStatus::Read, 'rating' => 5]);
    Book::factory()->withAuthors(['clarice lispéctor'])->create(['genre' => 'FICCAO'])
        ->readings()->create(['status' => ReadingStatus::Read, 'rating' => 3]);

    $profile = (new TasteProfileBuilder)->build();

    expect(array_keys($profile->genres))->toBe(['ficcao'])
        ->and($profile->genres['ficcao']->booksRead)->toBe(2)
        ->and($profile->genres['ficcao']->averageRating())->toBe(4.0)
        ->and(array_keys($profile->authors))->toBe(['clarice lispector'])
        ->and($profile->authors['clarice lispector']->booksRead)->toBe(2);
});
