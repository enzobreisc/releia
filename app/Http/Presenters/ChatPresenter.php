<?php

namespace App\Http\Presenters;

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Enums\ReadingStatus;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatEntry;
use App\Models\ChatProposal;
use App\Models\QueueItem;
use App\Services\Ai\Chat\ChatRole;
use App\Support\DateLabel;
use App\Support\Number;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class ChatPresenter
{
    private const BOOK_TOOLS = ['search_library', 'compare_books', 'related_to', 'get_queue'];

    private const BOOK_RESULT_KEYS = ['books', 'items'];

    private const MAX_BOOK_CARDS = 8;

    private const MAX_NOTE_DETAIL_LENGTH = 80;

    private const BOOK_CARD_KEYS = ['id', 'title', 'authors', 'cover_url', 'status', 'status_label'];

    /**
     * A proposal belongs to the first final answer stored after it was made.
     *
     * @param  Collection<int, ChatEntry>  $entries
     * @param  Collection<int, ChatProposal>  $proposals
     * @return list<array<string, mixed>>
     */
    public static function messages(Collection $entries, Collection $proposals): array
    {
        $messages = [];
        $toolNames = [];
        $toolEntries = [];
        $unplaced = $proposals->values();
        $queueEnd = (int) QueueItem::query()->max('position');

        foreach ($entries as $entry) {
            if ($entry->role === ChatRole::User) {
                $toolNames = [];
                $toolEntries = [];
                $messages[] = ['role' => ChatRole::User->value, 'text' => $entry->content, 'tools' => []];

                continue;
            }

            if ($entry->role === ChatRole::Tool) {
                $toolNames[] = (string) $entry->tool_name;
                $toolEntries[] = $entry;

                continue;
            }

            if (self::isFinalAnswer($entry)) {
                $placed = $unplaced->filter(fn (ChatProposal $proposal): bool => self::precedes($proposal, $entry))->values();
                $unplaced = $unplaced->reject(fn (ChatProposal $proposal): bool => self::precedes($proposal, $entry))->values();

                $messages[] = [
                    'role' => ChatRole::Assistant->value,
                    'text' => $entry->content,
                    'tools' => array_values(array_unique(array_map(self::toolLabel(...), $toolNames))),
                    'books' => self::bookCards($toolEntries, $entry->content),
                    'proposals' => $placed->map(fn (ChatProposal $proposal): array => self::proposalCard($proposal, $queueEnd))->values()->all(),
                ];
            }
        }

        return $messages;
    }

    /** @return array{id: int, title: string, authors: string}|null */
    public static function openBook(?Book $book): ?array
    {
        if ($book === null) {
            return null;
        }

        return [
            'id' => $book->id,
            'title' => $book->title,
            'authors' => $book->authors->pluck('name')->implode(', '),
        ];
    }

    /** @return array<string, mixed> */
    public static function conversationCard(ChatConversation $conversation): array
    {
        return [
            'id' => $conversation->id,
            'title' => $conversation->title,
            'updated_at' => DateLabel::shortDate($conversation->updated_at),
        ];
    }

    /**
     * @param  array<string, mixed>  $state  the tracker state of a conversation
     * @return array<string, mixed>
     */
    public static function turn(array $state): array
    {
        return [...$state, 'steps' => array_map(self::runningLabel(...), $state['steps'])];
    }

    public static function toolLabel(string $toolName): string
    {
        return match ($toolName) {
            'search_library' => __('Consultou a biblioteca'),
            'get_queue' => __('Consultou a fila'),
            'get_shopping_list' => __('Consultou as compras'),
            'reading_stats' => __('Calculou estatísticas'),
            'search_notes' => __('Procurou nas notas'),
            'find_books' => __('Buscou livros novos'),
            'lookup_price' => __('Consultou o preço'),
            'lookup_author' => __('Consultou o autor'),
            'propose_action' => __('Preparou uma proposta'),
            'taste_profile' => __('Consultou seu gosto de leitura'),
            'recommend_books' => __('Escolheu recomendações'),
            'compare_books' => __('Comparou livros'),
            'reading_timeline' => __('Consultou a linha do tempo'),
            'library_gaps' => __('Procurou lacunas na biblioteca'),
            'related_to' => __('Buscou livros parecidos'),
            'web_search' => __('Pesquisou na web'),
            default => __('Consultou os dados'),
        };
    }

    public static function runningLabel(string $toolName): string
    {
        return match ($toolName) {
            'search_library' => __('Consultando a biblioteca'),
            'get_queue' => __('Consultando a fila'),
            'get_shopping_list' => __('Consultando as compras'),
            'reading_stats' => __('Calculando estatísticas'),
            'search_notes' => __('Procurando nas notas'),
            'find_books' => __('Buscando livros novos'),
            'lookup_price' => __('Consultando o preço'),
            'lookup_author' => __('Consultando o autor'),
            'propose_action' => __('Preparando uma proposta'),
            'taste_profile' => __('Consultando seu gosto de leitura'),
            'recommend_books' => __('Escolhendo recomendações'),
            'compare_books' => __('Comparando livros'),
            'reading_timeline' => __('Consultando a linha do tempo'),
            'library_gaps' => __('Procurando lacunas na biblioteca'),
            'related_to' => __('Buscando livros parecidos'),
            'web_search' => __('Pesquisando na web'),
            default => __('Consultando os dados'),
        };
    }

    /**
     * @param  list<ChatEntry>  $toolEntries
     * @return list<array<string, mixed>>
     */
    private static function bookCards(array $toolEntries, string $answer): array
    {
        $ids = self::mentionedBookIds(self::toolBookTitles($toolEntries), $answer);

        if ($ids === []) {
            return [];
        }

        $books = Book::query()->with(['authors', 'currentReading'])->whereKey($ids)->get()->keyBy('id');

        $cards = [];

        foreach ($ids as $id) {
            $book = $books->get($id);

            if ($book !== null) {
                $cards[] = Arr::only(BookPresenter::card($book), self::BOOK_CARD_KEYS);
            }
        }

        return $cards;
    }

    /**
     * @param  list<ChatEntry>  $toolEntries
     * @return array<int, string> title by book id, in order of appearance
     */
    private static function toolBookTitles(array $toolEntries): array
    {
        $titles = [];

        foreach ($toolEntries as $entry) {
            if (! in_array($entry->tool_name, self::BOOK_TOOLS, true)) {
                continue;
            }

            foreach (self::resultBooks($entry->content) as $book) {
                $titles[$book['id']] ??= $book['title'];
            }
        }

        return $titles;
    }

    /**
     * @return list<array{id: int, title: string}>
     */
    private static function resultBooks(string $content): array
    {
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            return [];
        }

        $books = [];

        foreach (self::listedBooks($decoded) as $book) {
            if (! is_array($book) || ! is_int($book['id'] ?? null) || ! is_string($book['title'] ?? null)) {
                continue;
            }

            if (Book::normalizeSearch($book['title']) === '') {
                continue;
            }

            $books[] = ['id' => $book['id'], 'title' => $book['title']];
        }

        return $books;
    }

    /**
     * @param  array<array-key, mixed>  $result
     * @return array<array-key, mixed>
     */
    private static function listedBooks(array $result): array
    {
        foreach (self::BOOK_RESULT_KEYS as $key) {
            if (is_array($result[$key] ?? null)) {
                return $result[$key];
            }
        }

        return [];
    }

    /**
     * @param  array<int, string>  $titlesById
     * @return list<int>
     */
    private static function mentionedBookIds(array $titlesById, string $answer): array
    {
        $normalizedAnswer = Book::normalizeSearch($answer);
        $ids = [];

        foreach ($titlesById as $id => $title) {
            if (str_contains($normalizedAnswer, Book::normalizeSearch($title))) {
                $ids[] = $id;
            }
        }

        return array_slice($ids, 0, self::MAX_BOOK_CARDS);
    }

    private static function isFinalAnswer(ChatEntry $entry): bool
    {
        return $entry->role === ChatRole::Assistant
            && $entry->content !== ''
            && ($entry->tool_calls ?? []) === [];
    }

    private static function precedes(ChatProposal $proposal, ChatEntry $entry): bool
    {
        return $proposal->after_entry_id === null || $proposal->after_entry_id < $entry->id;
    }

    /** @return array<string, mixed> */
    private static function proposalCard(ChatProposal $proposal, int $queueEnd): array
    {
        return [
            'id' => $proposal->id,
            'kind' => $proposal->kind->value,
            'status' => $proposal->status->value,
            'label' => $proposal->kind->label(),
            'title' => self::cardTitle($proposal),
            'author' => $proposal->author,
            'detail' => self::proposalDetail($proposal, $queueEnd),
        ];
    }

    /** A goal has no book, so its card is named after the kind. */
    private static function cardTitle(ChatProposal $proposal): string
    {
        return $proposal->kind === ProposalKind::SetGoal ? __('Meta de leitura') : $proposal->title;
    }

    private static function proposalDetail(ChatProposal $proposal, int $queueEnd): ?string
    {
        return match ($proposal->kind) {
            ProposalKind::AddToQueue => self::queueDetail($proposal, $queueEnd),
            ProposalKind::RateBook => self::ratingDetail($proposal),
            ProposalKind::ChangeStatus => self::statusDetail($proposal),
            ProposalKind::AddNote => self::noteDetail($proposal),
            ProposalKind::SetGoal => self::goalDetail($proposal),
            ProposalKind::AddToShopping,
            ProposalKind::MarkWantToRead,
            ProposalKind::SaveSuggestion => null,
        };
    }

    private static function queueDetail(ChatProposal $proposal, int $queueEnd): ?string
    {
        return match ($proposal->status) {
            ProposalStatus::Pending => self::positionLabel($queueEnd + 1),
            ProposalStatus::Confirmed => isset($proposal->result['position']) ? self::positionLabel((int) $proposal->result['position']) : null,
            ProposalStatus::Discarded => null,
        };
    }

    private static function ratingDetail(ChatProposal $proposal): ?string
    {
        $rating = $proposal->payload['rating'] ?? null;

        if ($proposal->status === ProposalStatus::Discarded || ! is_int($rating)) {
            return null;
        }

        return __('Nota :rating de 5', ['rating' => $rating]);
    }

    private static function statusDetail(ChatProposal $proposal): ?string
    {
        $status = $proposal->payload['status'] ?? null;

        if ($proposal->status === ProposalStatus::Discarded || ! is_string($status)) {
            return null;
        }

        return ReadingStatus::tryFrom($status)?->label();
    }

    private static function noteDetail(ChatProposal $proposal): ?string
    {
        $body = $proposal->payload['body'] ?? null;

        if ($proposal->status === ProposalStatus::Discarded || ! is_string($body)) {
            return null;
        }

        return Str::limit($body, self::MAX_NOTE_DETAIL_LENGTH);
    }

    private static function goalDetail(ChatProposal $proposal): ?string
    {
        $yearly = $proposal->payload['yearly'] ?? null;
        $daily = $proposal->payload['daily'] ?? null;

        if ($proposal->status === ProposalStatus::Discarded) {
            return null;
        }

        $parts = [
            is_int($yearly) ? self::yearlyGoalLabel($yearly) : null,
            is_int($daily) ? self::dailyGoalLabel($daily) : null,
        ];

        return implode(', ', array_filter($parts)) ?: null;
    }

    private static function yearlyGoalLabel(int $books): string
    {
        $count = ['count' => Number::format($books)];

        return $books === 1 ? __(':count livro por ano', $count) : __(':count livros por ano', $count);
    }

    private static function dailyGoalLabel(int $pages): string
    {
        $count = ['count' => Number::format($pages)];

        return $pages === 1 ? __(':count página por dia', $count) : __(':count páginas por dia', $count);
    }

    private static function positionLabel(int $position): string
    {
        return __('posição :position', ['position' => Number::format($position)]);
    }
}
