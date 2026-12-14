<?php

use App\Models\Book;
use App\Models\Bookshelf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

const FREE_SHELVES_MIGRATION = 'migrations/2026_12_13_100000_make_bookshelves_free.php';
const SEEDED_SHELF_NAMES = ['Prateleira 1', 'Prateleira 2', 'Prateleira 3', 'Prateleira 4', 'Prateleira 5'];

/**
 * @param  array<string, mixed>  $attributes
 */
function bookcaseBook(string $title, string $author, array $attributes = []): Book
{
    return Book::factory()->withAuthors([$author])->create(['title' => $title, ...$attributes]);
}

function shelfAt(int $position): Bookshelf
{
    return Bookshelf::query()->where('position', $position)->firstOrFail();
}

function placeOnShelf(Book $book, ?Bookshelf $shelf): void
{
    test()->patch(route('books.move', $book), ['before_book_id' => null, 'bookshelf_id' => $shelf?->id])->assertRedirect();
}

/**
 * @return array<string, list<string>> shelf name => titles on it, in shelf order
 */
function shelfContents(): array
{
    $contents = [];

    foreach (Bookshelf::query()->orderBy('position')->get() as $shelf) {
        $contents[$shelf->name] = Book::query()->where('bookshelf_id', $shelf->id)->pluck('title')->sort()->values()->all();
    }

    return $contents;
}

test('a new bookcase starts with five empty shelves in order', function () {
    expect(Bookshelf::query()->orderBy('position')->pluck('name')->all())->toBe(SEEDED_SHELF_NAMES)
        ->and(Bookshelf::query()->orderBy('position')->pluck('position')->all())->toBe([0, 1, 2, 3, 4])
        ->and(Book::query()->whereNotNull('bookshelf_id')->count())->toBe(0);
});

test('the migration unshelves every book and replaces the grouped shelves with five empty ones', function () {
    $book = bookcaseBook('A', 'Ana Alves');
    $migration = require database_path(FREE_SHELVES_MIGRATION);
    $migration->down();
    DB::table('bookshelves')->insert([
        'name' => 'Rocco', 'position' => 0, 'grouping' => 'publisher', 'group_keys' => json_encode(['rocco']),
        'is_catch_all' => false, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('books')->where('id', $book->id)->update([
        'bookshelf_id' => DB::table('bookshelves')->value('id'), 'shelf_position' => 3,
    ]);

    $migration->up();

    expect(Bookshelf::query()->orderBy('position')->pluck('name')->all())->toBe(SEEDED_SHELF_NAMES)
        ->and(array_intersect(['grouping', 'group_keys', 'is_catch_all'], Schema::getColumnListing('bookshelves')))->toBe([])
        ->and($book->refresh()->bookshelf_id)->toBeNull()
        ->and($book->shelf_position)->toBeNull();
});

test('rolling the migration back restores the grouping columns', function () {
    $migration = require database_path(FREE_SHELVES_MIGRATION);

    $migration->down();

    expect(Schema::getColumnListing('bookshelves'))->toContain('grouping', 'group_keys', 'is_catch_all');
});

test('a book added later is on no shelf', function () {
    $book = bookcaseBook('A', 'Ana Alves');

    expect($book->fresh()->bookshelf_id)->toBeNull();
});

test('a book dropped on an empty shelf stands on it', function () {
    $a = bookcaseBook('A', 'Ana Alves');

    placeOnShelf($a, shelfAt(1));

    expect($a->refresh()->bookshelf_id)->toBe(shelfAt(1)->id);
});

test('a book moved to no shelf goes back to no shelf and is not deleted', function () {
    $a = bookcaseBook('A', 'Ana Alves');
    placeOnShelf($a, shelfAt(0));

    placeOnShelf($a, null);

    expect($a->refresh()->bookshelf_id)->toBeNull()
        ->and(Book::query()->whereKey($a->id)->exists())->toBeTrue();
});

test('a book moved between shelves leaves the others alone', function () {
    $a = bookcaseBook('A', 'Ana Alves');
    bookcaseBook('B', 'Beto Barros');
    placeOnShelf($a, shelfAt(0));
    $b = Book::query()->where('title', 'B')->firstOrFail();
    placeOnShelf($b, shelfAt(0));

    placeOnShelf($a, shelfAt(1));

    expect(shelfContents())->toBe([
        'Prateleira 1' => ['B'],
        'Prateleira 2' => ['A'],
        'Prateleira 3' => [],
        'Prateleira 4' => [],
        'Prateleira 5' => [],
    ]);
});

test('a shelf can be added, renamed and removed by hand', function () {
    $this->post(route('bookshelves.store'), ['name' => '  Favoritos '])->assertRedirect();
    $favorites = Bookshelf::query()->where('name', 'Favoritos')->firstOrFail();
    expect($favorites->position)->toBe(5);

    $this->patch(route('bookshelves.update', $favorites), ['name' => 'Preferidos'])->assertRedirect();
    expect($favorites->refresh()->name)->toBe('Preferidos');

    $this->delete(route('bookshelves.destroy', $favorites))->assertRedirect();
    expect(Bookshelf::query()->whereKey($favorites->id)->exists())->toBeFalse();
});

test('removing a shelf keeps its books and leaves them on no shelf', function () {
    $a = bookcaseBook('A', 'Ana Alves');
    placeOnShelf($a, shelfAt(0));

    $this->delete(route('bookshelves.destroy', shelfAt(0)))->assertRedirect();

    expect($a->refresh()->bookshelf_id)->toBeNull()
        ->and(Bookshelf::query()->count())->toBe(4);
});

test('a shelf needs a name', function () {
    $this->post(route('bookshelves.store'), ['name' => ''])->assertSessionHasErrors('name');
});

test('a move must say which shelf the book goes to, and the shelf must exist', function () {
    $a = bookcaseBook('A', 'Ana Alves');

    $this->patch(route('books.move', $a), ['before_book_id' => null])->assertSessionHasErrors('bookshelf_id');
    $this->patch(route('books.move', $a), ['before_book_id' => null, 'bookshelf_id' => 999])->assertSessionHasErrors('bookshelf_id');
});

test('the library sends the shelves by position and each book its shelf', function () {
    $a = bookcaseBook('A', 'Ana Alves');
    placeOnShelf($a, shelfAt(1));

    $this->get(route('library.index'))->assertInertia(fn (Assert $page) => $page
        ->has('bookcase', 5)
        ->where('bookcase.0', ['id' => shelfAt(0)->id, 'name' => 'Prateleira 1'])
        ->where('books.0.bookshelf_id', shelfAt(1)->id));
});

test('moving a book leaves updated_at alone, since it versions the cover url', function () {
    $this->travelTo('2026-01-01 10:00:00');
    $a = bookcaseBook('A', 'Ana Alves', []);
    $this->travelTo('2026-02-01 10:00:00');

    placeOnShelf($a, shelfAt(0));

    expect($a->refresh()->updated_at?->toDateString())->toBe('2026-01-01');
});

test('a book stands on the shelf until it is laid down', function () {
    $book = bookcaseBook('A', 'Ana Alves');

    expect($book->fresh()->is_lying_down)->toBeFalse();

    $this->patch(route('books.posture', $book), ['is_lying_down' => true])->assertRedirect();
    expect($book->fresh()->is_lying_down)->toBeTrue();

    $this->patch(route('books.posture', $book), ['is_lying_down' => false])->assertRedirect();
    expect($book->fresh()->is_lying_down)->toBeFalse();
});

test('laying a book down keeps its cover version', function () {
    $book = bookcaseBook('A', 'Ana Alves');
    $updatedAt = $book->fresh()->updated_at;

    $this->travel(1)->minutes();
    $this->patch(route('books.posture', $book), ['is_lying_down' => true]);

    expect($book->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();
});

test('the library tells the shelf which books are lying down', function () {
    $book = bookcaseBook('A', 'Ana Alves', ['is_lying_down' => true]);

    $this->get(route('library.index', ['view' => 'bookcase']))->assertInertia(fn (Assert $page) => $page
        ->where('books.0.id', $book->id)
        ->where('books.0.is_lying_down', true));
});
