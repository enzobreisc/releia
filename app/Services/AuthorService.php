<?php

namespace App\Services;

use App\Models\Author;
use App\Models\Book;
use App\Services\BookLookup\BookCandidate;
use App\Services\BookLookup\BrasilApiProvider;
use App\Services\BookLookup\OpenLibraryProvider;
use App\Support\BookIdentity;
use App\Support\Isbn;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * An author's works. Identity comes from Open Library keys, not the name: the key comes
 * from the ISBN of one of their books you own (unambiguous) and, only without an ISBN, from
 * a name that leaves no doubt. If neither identifies the author, no works are shown (better
 * nothing than the works of a namesake).
 */
class AuthorService
{
    private const CACHE_DAYS = 7;

    /** How many works the page resolves to Portuguese (one or more calls each). */
    private const MAX_WORKS = 30;

    /** Brazilian editions tried per work until one has a title on BrasilAPI. */
    private const ISBN_TRIES = 3;

    public function __construct(
        private readonly OpenLibraryProvider $openLibrary,
        private readonly BrasilApiProvider $brasilApi,
        private readonly BookLookupService $lookup,
        private readonly AuthorGroups $groups,
    ) {}

    /**
     * The author's keys, stored after the first time. Empty: there was no way to be sure.
     *
     * @return list<string>
     */
    public function keys(Author $author): array
    {
        if ($author->open_library_key !== null && $author->open_library_key !== '') {
            return explode(',', $author->open_library_key);
        }

        $keys = $this->keysFromBooks($author);

        if ($keys === []) {
            $keys = $this->openLibrary->authorKeysByName($author->name);
        }

        if ($keys === []) {
            $keys = $this->confirmedByLibrary($author);
        }

        // A network failure must not become "author without identity" forever: only what was found is stored.
        if ($keys !== []) {
            $author->update(['open_library_key' => implode(',', $keys)]);
        }

        return $keys;
    }

    /**
     * Keys from what the author wrote and you own: ISBN first, title when Open Library does
     * not know the edition. The book is the anchor, so namesakes stay out.
     *
     * @return list<string>
     */
    private function keysFromBooks(Author $author): array
    {
        $books = $author->books()->limit(5)->get(['books.id', 'title', 'isbn_13']);

        foreach ($books as $book) {
            $isbnKeys = $book->isbn_13 !== null ? $this->openLibrary->authorKeysForIsbn($book->isbn_13, $author->name) : [];

            // The ISBN may be listed under a misspelled duplicate of the author ("Machado de Assís"),
            // so the title search adds the main record.
            $keys = array_values(array_unique([...$isbnKeys, ...$this->openLibrary->authorKeysForTitle($book->title, $author->name)]));

            if ($keys !== []) {
                return $keys;
            }
        }

        return [];
    }

    /**
     * Last resort: records with exactly the author's name (common for famous authors, whom
     * Open Library duplicates). Only counts when one of your books is among their works, by ISBN.
     *
     * @return list<string>
     */
    private function confirmedByLibrary(Author $author): array
    {
        $candidates = array_keys(array_filter($this->openLibrary->authorKeyCandidatesByName($author->name), fn (int $count) => $count >= 5));

        if ($candidates === []) {
            return [];
        }

        $owned = $this->ownedKeys(collect([$author]));

        foreach ($this->openLibrary->worksByAuthorKeys($candidates) as $work) {
            $keys = [...array_map(fn (string $isbn) => 'isbn:'.$isbn, $work['isbns']), 'title:'.BookIdentity::normalizeTitle($work['candidate']->title)];

            if (array_intersect($keys, $owned) !== []) {
                return $candidates;
            }
        }

        return [];
    }

    /**
     * Authors in the library that are the same person, the author included.
     *
     * @return Collection<int, Author>
     */
    public function sameAuthors(Author $author): Collection
    {
        return $this->groups->containing($author);
    }

    /**
     * The author's works not in the library yet, most popular first.
     *
     * @return array{verified: bool, items: list<array<string, mixed>>}
     */
    public function works(Author $author): array
    {
        $keys = $this->keys($author);

        if ($keys === []) {
            return ['verified' => false, 'items' => []];
        }

        $works = $this->cachedWorks($keys);

        $owned = $this->ownedKeys($this->sameAuthors($author));
        $seen = [];
        $items = [];

        foreach ($works as $work) {
            if (count($items) >= self::MAX_WORKS) {
                break;
            }

            // Open Library lists translations as separate works: only one with a Brazilian edition counts.
            $brazilian = array_values(array_filter($work['isbns'], Isbn::isBrazilian(...)));

            if (! $work['portuguese'] || $brazilian === []) {
                continue;
            }

            $original = BookIdentity::normalizeTitle($work['candidate']->title);

            if (array_intersect(['title:'.$original, ...array_map(fn (string $isbn) => 'isbn:'.$isbn, $work['isbns'])], $owned) !== []) {
                continue;
            }

            $edition = $this->portugueseEdition($brazilian);

            if ($edition === null) {
                continue;
            }

            $title = BookIdentity::normalizeTitle($edition->title);

            // No title, a title that is the author's name, a repeat (same work in other editions) or already in the library.
            if ($title === '' || isset($seen[$title]) || in_array('title:'.$title, $owned, true) || in_array($title, array_map(BookIdentity::normalize(...), $work['candidate']->authors), true)) {
                continue;
            }

            $seen[$title] = true;
            $items[] = [
                'title' => $edition->title,
                'year' => $work['candidate']->publishedYear ?? $edition->publishedYear,
                'cover_url' => $edition->coverUrl ?? $work['candidate']->coverUrl,
                'work_key' => $work['candidate']->workKey,
                'edition_count' => $work['candidate']->editionCount,
                'portuguese' => true,
                'isbn_13' => $edition->isbn13,
            ];
        }

        return ['verified' => true, 'items' => $items];
    }

    /**
     * Cached as plain arrays: the cache does not unserialize objects (`cache.serializable_classes`),
     * so a cached BookCandidate would come back as an incomplete class and break the request.
     *
     * @param  list<string>  $keys
     * @return list<array{candidate: BookCandidate, isbns: list<string>, portuguese: bool}>
     */
    private function cachedWorks(array $keys): array
    {
        $cacheKey = 'author-works:v3:'.implode(',', $keys);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return array_values(array_map(fn (array $work) => ['candidate' => BookCandidate::fromArray($work['candidate']), 'isbns' => $work['isbns'], 'portuguese' => $work['portuguese']], $cached));
        }

        $works = $this->openLibrary->worksByAuthorKeys($keys);

        // Empty may be a network failure: do not cache it.
        if ($works !== []) {
            Cache::put($cacheKey, array_map(fn (array $work) => [...$work, 'candidate' => $work['candidate']->toArray()], $works), now()->addDays(self::CACHE_DAYS));
        }

        return $works;
    }

    /**
     * Portuguese edition by ISBN: BrasilAPI first (Brazilian catalog, right title) and,
     * when it does not know it, the other sources.
     *
     * @param  list<string>  $isbns  the work's Brazilian ISBNs
     */
    private function portugueseEdition(array $isbns): ?BookCandidate
    {
        foreach (array_slice($isbns, 0, self::ISBN_TRIES) as $isbn) {
            $key = 'author-edition:'.$isbn;
            $cached = Cache::get($key);

            if ($cached !== null) {
                return BookCandidate::fromArray($cached);
            }

            $edition = $this->brasilApi->findByIsbn($isbn);

            if ($edition !== null) {
                Cache::put($key, $edition->toArray(), now()->addDays(30));

                return $edition;
            }
        }

        // lookup->findByIsbn keeps its own cache.
        return $this->lookup->findByIsbn($isbns[0]);
    }

    /**
     * Keys of what you already own by these authors: ISBNs (13 and 10) and titles.
     *
     * @param  Collection<int, Author>  $authors
     * @return list<string>
     */
    private function ownedKeys(Collection $authors): array
    {
        $keys = [];

        $books = Book::query()
            ->whereHas('authors', fn ($query) => $query->whereIn('authors.id', $authors->pluck('id')))
            ->get(['title', 'isbn_13', 'isbn_10']);

        foreach ($books as $book) {
            $keys[] = 'title:'.BookIdentity::normalizeTitle($book->title);

            foreach ([$book->isbn_13, $book->isbn_10] as $isbn) {
                if ($isbn !== null && $isbn !== '') {
                    $keys[] = 'isbn:'.(Isbn::toIsbn13($isbn) ?? $isbn);
                }
            }
        }

        return array_values(array_unique($keys));
    }
}
