<?php

use App\Enums\Locale;
use App\Enums\StoreType;
use App\Models\Book;
use App\Models\Recommendation;
use App\Services\LocaleService;
use App\Services\ProfileService;
use App\Services\QueueService;
use App\Services\ShoppingService;

$ownedIsbn = '9780132350884';
$readerName = 'Marina';
$readerBio = 'I read a little every day, mostly Brazilian literature.';

Book::query()->where('title', 'Clean Code')->update(['isbn_13' => $ownedIsbn]);

app(QueueService::class)->add(Book::query()->where('title', 'Duna')->firstOrFail());

$shopping = app(ShoppingService::class);
$shopping->add([
    'title' => 'Dune Messiah',
    'author' => 'Frank Herbert',
    'store_type' => StoreType::Bookstore->value,
    'estimated_price_cents' => 6490,
]);
$shopping->add([
    'title' => 'Clean Architecture',
    'author' => 'Robert C. Martin',
    'store_type' => StoreType::UsedBookstore->value,
    'estimated_price_cents' => 4200,
]);

$suggestions = [
    ['Quincas Borba', 'Machado de Assis', 'Memórias Póstumas de Brás Cubas'],
    ['O Senhor dos Anéis', 'J. R. R. Tolkien', 'O Hobbit'],
    ['Código Limpo na Prática', 'Robert C. Martin', 'Clean Code'],
];

foreach ($suggestions as [$title, $author, $basedOn]) {
    Recommendation::factory()->create([
        'title' => $title,
        'author' => $author,
        'reason' => "same author as {$basedOn}",
        'based_on_book_id' => Book::query()->where('title', $basedOn)->firstOrFail()->id,
    ]);
}

$profile = app(ProfileService::class);
$profile->updateReader($readerName, $readerBio);

foreach (['Torto Arado', 'Pequeno Manual Antirracista', 'O Hobbit'] as $title) {
    $profile->pin(Book::query()->where('title', $title)->firstOrFail());
}

app(LocaleService::class)->change(Locale::En);
