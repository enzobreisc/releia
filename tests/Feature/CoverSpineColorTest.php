<?php

use App\Models\Book;
use App\Services\CoverStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

const SPINE_COLOR_MIGRATION = 'migrations/2026_12_05_100000_add_spine_color_to_books.php';

beforeEach(function () {
    Storage::fake('local');
});

test('downloading a cover stores the spine color read from it', function () {
    Http::fake(['covers.openlibrary.org/*' => Http::response(paintedCover([200, 40, 40], [40, 40, 200], 600, 900), 200, ['Content-Type' => 'image/png'])]);
    $book = Book::factory()->create();

    app(CoverStore::class)->download($book, 'https://covers.openlibrary.org/b/id/1-L.jpg');

    expect($book->refresh()->spine_color)->toBe('#c82828');
});

test('replacing the cover recomputes the spine color', function () {
    $book = Book::factory()->create();
    $store = app(CoverStore::class);

    $store->store($book, UploadedFile::fake()->createWithContent('cover.png', paintedCover([200, 40, 40], [200, 40, 40])));
    $store->store($book, UploadedFile::fake()->createWithContent('cover.png', paintedCover([40, 40, 200], [40, 40, 200])));

    expect($book->refresh()->spine_color)->toBe('#2828c8');
});

test('a cover GD cannot read is kept without a spine color', function () {
    Http::fake(['covers.openlibrary.org/*' => Http::response(str_repeat('x', 2048), 200, ['Content-Type' => 'image/jpeg'])]);
    $book = Book::factory()->create();

    expect(app(CoverStore::class)->download($book, 'https://covers.openlibrary.org/b/id/1-L.jpg'))->toBeTrue();

    expect($book->refresh()->cover_path)->not->toBeNull()
        ->and($book->spine_color)->toBeNull();
});

test('the migration backfills the spine color of books with a stored cover', function () {
    Storage::disk('local')->put('covers/1.png', paintedCover([200, 40, 40], [200, 40, 40], 600, 900));
    Storage::disk('local')->put('covers/2.jpg', 'corrupt');
    $withCover = Book::factory()->create(['cover_path' => 'covers/1.png']);
    $corrupt = Book::factory()->create(['cover_path' => 'covers/2.jpg']);
    $missing = Book::factory()->create(['cover_path' => 'covers/missing.jpg']);
    $withoutCover = Book::factory()->create();

    $migration = require database_path(SPINE_COLOR_MIGRATION);
    $migration->down();
    $migration->up();

    expect(DB::table('books')->where('id', $withCover->id)->value('spine_color'))->toBe('#c82828')
        ->and(DB::table('books')->where('id', $corrupt->id)->value('spine_color'))->toBeNull()
        ->and(DB::table('books')->where('id', $missing->id)->value('spine_color'))->toBeNull()
        ->and(DB::table('books')->where('id', $withoutCover->id)->value('spine_color'))->toBeNull();
});
