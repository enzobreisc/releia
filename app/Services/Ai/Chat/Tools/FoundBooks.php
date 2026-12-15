<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\BookSource;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatEntry;
use App\Services\Ai\Chat\ChatRole;
use App\Services\BookLookup\BookCandidate;

/** The books find_books returned in a conversation, as the tool messages stored them. */
final class FoundBooks
{
    private const FIND_BOOKS = 'find_books';

    /** @return TitleMatch<BookCandidate> */
    public function match(ChatConversation $conversation, ProposedAction $action): TitleMatch
    {
        return TitleMatcher::match(
            $action->title,
            $this->in($conversation),
            fn (BookCandidate $book): string => $book->title,
            $this->authorFilter($action->author),
        );
    }

    /** @return list<BookCandidate> newest search first, each book once */
    private function in(ChatConversation $conversation): array
    {
        $books = [];
        $seen = [];

        $entries = ChatEntry::query()
            ->where('chat_conversation_id', $conversation->id)
            ->where('role', ChatRole::Tool)
            ->where('tool_name', self::FIND_BOOKS)
            ->latest('id')
            ->get(['content']);

        foreach ($entries as $entry) {
            foreach ($this->booksIn($entry->content) as $book) {
                $key = Book::normalizeSearch($book->title).'|'.$book->isbn13;

                if (! isset($seen[$key])) {
                    $seen[$key] = true;
                    $books[] = $book;
                }
            }
        }

        return $books;
    }

    /** @return list<BookCandidate> */
    private function booksIn(string $content): array
    {
        $decoded = json_decode($content, true);
        $entries = is_array($decoded) && is_array($decoded['books'] ?? null) ? $decoded['books'] : [];

        return array_values(array_filter(array_map($this->candidateOf(...), $entries)));
    }

    private function candidateOf(mixed $entry): ?BookCandidate
    {
        $title = is_array($entry) ? BookCandidate::nonEmptyString($entry['title'] ?? null) : null;

        if ($title === null) {
            return null;
        }

        return new BookCandidate(
            title: $title,
            source: BookSource::OpenLibrary,
            isbn13: BookCandidate::nonEmptyString($entry['isbn'] ?? null),
            authors: BookCandidate::uniqueAuthors(is_array($entry['authors'] ?? null) ? $entry['authors'] : []),
            publishedYear: BookCandidate::positiveInt($entry['year'] ?? null),
            pages: BookCandidate::positiveInt($entry['pages'] ?? null),
        );
    }

    /** @return (callable(BookCandidate): bool)|null */
    private function authorFilter(?string $author): ?callable
    {
        if ($author === null) {
            return null;
        }

        return fn (BookCandidate $book): bool => array_any($book->authors, fn (string $name): bool => TextMatch::authorMatches($name, $author));
    }
}
