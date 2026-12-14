<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Bookshelf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class Bookcase
{
    /**
     * @return Collection<int, Bookshelf>
     */
    public function shelves(): Collection
    {
        return Bookshelf::query()->orderBy('position')->orderBy('id')->get();
    }

    public function addShelf(string $name): void
    {
        Bookshelf::create(['name' => $name, 'position' => (int) Bookshelf::max('position') + 1]);
    }

    public function placeOn(Book $book, ?int $bookshelfId): void
    {
        $this->withoutTouchingBooks(fn () => Book::query()->whereKey($book->id)->update(['bookshelf_id' => $bookshelfId]));
    }

    public function removeShelf(Bookshelf $bookshelf): void
    {
        DB::transaction(function () use ($bookshelf) {
            $this->withoutTouchingBooks(fn () => Book::query()->where('bookshelf_id', $bookshelf->id)->update(['bookshelf_id' => null]));
            $bookshelf->delete();
        });
    }

    /** `updated_at` versions the cover URL, so rearranging must not make every cover download again. */
    private function withoutTouchingBooks(callable $change): void
    {
        Book::withoutTimestamps($change);
    }
}
