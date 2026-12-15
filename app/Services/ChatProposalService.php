<?php

namespace App\Services;

use App\Enums\BookSource;
use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Enums\ReadingStatus;
use App\Enums\StoreType;
use App\Models\Book;
use App\Models\ChatConversation;
use App\Models\ChatProposal;
use App\Models\QueueItem;
use App\Models\ShoppingItem;
use App\Services\Ai\Chat\Tools\ProposalPayload;
use App\Services\BookLookup\BookCandidate;
use App\Services\Recommendation\CandidateRecords;
use App\Services\Recommendation\PendingRecommendations;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turns a confirmed proposal into the same writes the screens make, through their services.
 */
class ChatProposalService
{
    public const REASON_BOOK_MISSING = 'book_missing';

    public const REASON_NO_LONGER_APPLICABLE = 'no_longer_applicable';

    public function __construct(
        private readonly QueueService $queue,
        private readonly ReadingService $readings,
        private readonly ShoppingService $shopping,
        private readonly PendingRecommendations $suggestions,
        private readonly CandidateRecords $records,
        private readonly CoverStore $covers,
        private readonly NoteService $notes,
        private readonly GoalService $goals,
    ) {}

    /** @return bool whether this call ended the proposal Confirmed */
    public function confirm(ChatProposal $proposal): bool
    {
        return DB::transaction(function () use ($proposal): bool {
            if (! $this->isPending($proposal)) {
                return false;
            }

            [$status, $result] = $this->outcomeOf($proposal);

            $proposal->forceFill(['status' => $status, 'result' => $result])->save();

            return $status === ProposalStatus::Confirmed;
        });
    }

    public function discard(ChatProposal $proposal): void
    {
        if (! $this->isPending($proposal)) {
            return;
        }

        $proposal->forceFill(['status' => ProposalStatus::Discarded])->save();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, ChatProposal> the proposals this call ended Confirmed
     */
    public function confirmMany(array $ids): Collection
    {
        $confirmed = [];

        foreach (ChatProposal::query()->whereKey($ids)->orderBy('id')->get() as $proposal) {
            if ($this->confirm($proposal)) {
                $confirmed[] = $proposal;
            }
        }

        return new Collection($confirmed);
    }

    /** @param list<int> $ids */
    public function discardMany(array $ids): void
    {
        foreach (ChatProposal::query()->whereKey($ids)->orderBy('id')->get() as $proposal) {
            $this->discard($proposal);
        }
    }

    /**
     * A turn that ends without a final answer leaves its pending proposals behind, and the presenter would
     * attach them to a later answer; only proposals newer than the turn's start belong to it.
     */
    public function deletePendingAfter(ChatConversation $conversation, int $latestProposalId): void
    {
        ChatProposal::query()
            ->where('chat_conversation_id', $conversation->id)
            ->where('status', ProposalStatus::Pending)
            ->where('id', '>', $latestProposalId)
            ->delete();
    }

    /**
     * The result the action would leave if it is already done, so nothing is written twice.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    public function doneResult(ProposalKind $kind, string $title, ?Book $book, array $payload = []): ?array
    {
        return match ($kind) {
            ProposalKind::AddToQueue => $book === null ? null : $this->queuedResult($book),
            ProposalKind::AddToShopping => $this->unboughtShoppingResult($title),
            ProposalKind::MarkWantToRead => $book?->currentReading?->status === ReadingStatus::WantToRead ? [] : null,
            ProposalKind::SaveSuggestion => null,
            ProposalKind::RateBook => $this->ratedResult($book, $payload),
            ProposalKind::ChangeStatus => $this->statusDoneResult($book, $payload),
            ProposalKind::AddNote => null,
            ProposalKind::SetGoal => $this->goalDoneResult($payload),
        };
    }

    public function pendingProposal(ChatConversation $conversation, ProposalKind $kind, string $title): ?ChatProposal
    {
        $key = Book::normalizeSearch($title);

        return ChatProposal::query()
            ->where('chat_conversation_id', $conversation->id)
            ->where('kind', $kind)
            ->where('status', ProposalStatus::Pending)
            ->get()
            ->first(fn (ChatProposal $proposal): bool => Book::normalizeSearch($proposal->title) === $key);
    }

    public function hasPendingProposal(ChatConversation $conversation, ProposalKind $kind, string $title): bool
    {
        return $this->pendingProposal($conversation, $kind, $title) instanceof ChatProposal;
    }

    /** @return array{ProposalStatus, array<string, mixed>} */
    private function outcomeOf(ChatProposal $proposal): array
    {
        if (! ProposalPayload::isValid($proposal->kind, $proposal->payload ?? [])) {
            return $this->noLongerApplicable();
        }

        $done = $this->doneResult($proposal->kind, $proposal->title, $proposal->book, $proposal->payload ?? []);

        if ($done !== null) {
            return [ProposalStatus::Confirmed, $done];
        }

        if (! $this->isApplicable($proposal)) {
            return $this->noLongerApplicable();
        }

        $result = $this->perform($proposal);

        if ($result === null) {
            return [ProposalStatus::Discarded, ['reason' => self::REASON_BOOK_MISSING]];
        }

        return [ProposalStatus::Confirmed, $result];
    }

    /** @return array{ProposalStatus, array<string, mixed>} */
    private function noLongerApplicable(): array
    {
        return [ProposalStatus::Discarded, ['reason' => self::REASON_NO_LONGER_APPLICABLE]];
    }

    /** A proposal whose book is gone is left to perform, which reports it as missing. */
    private function isApplicable(ChatProposal $proposal): bool
    {
        if ($proposal->kind === ProposalKind::SaveSuggestion) {
            return ! $this->records->isInLibrary($this->candidateOf($proposal));
        }

        return $proposal->book === null
            || $proposal->kind->isApplicableTo($proposal->book->currentReading?->status);
    }

    /** @return array<string, mixed>|null the result, or null when the proposal can no longer be applied */
    private function perform(ChatProposal $proposal): ?array
    {
        return match ($proposal->kind) {
            ProposalKind::AddToQueue => $this->addToQueue($proposal->book),
            ProposalKind::AddToShopping => $this->addToShopping($proposal),
            ProposalKind::MarkWantToRead => $this->markWantToRead($proposal->book),
            ProposalKind::SaveSuggestion => $this->saveSuggestion($proposal),
            ProposalKind::RateBook => $this->rateBook($proposal),
            ProposalKind::ChangeStatus => $this->changeStatus($proposal),
            ProposalKind::AddNote => $this->addNote($proposal),
            ProposalKind::SetGoal => $this->setGoal($proposal->payload ?? []),
        };
    }

    /** @return array<string, mixed> the suggestion already made for this book, or a new one */
    private function saveSuggestion(ChatProposal $proposal): array
    {
        $candidate = $this->candidateOf($proposal);
        $recorded = $this->records->recommendationFor($candidate);

        if ($recorded !== null) {
            return ['recommendation_id' => $recorded->id];
        }

        return ['recommendation_id' => $this->suggestions->storeFromAssistant($this->withCover($candidate))];
    }

    private function candidateOf(ChatProposal $proposal): BookCandidate
    {
        $details = $proposal->candidate ?? [];

        return new BookCandidate(
            title: $proposal->title,
            source: BookSource::OpenLibrary,
            isbn13: $details['isbn13'] ?? null,
            authors: $details['authors'] ?? [],
            publishedYear: $details['year'] ?? null,
            pages: $details['pages'] ?? null,
        );
    }

    /** The cover is looked up by ISBN, as for the suggestions of the library. */
    private function withCover(BookCandidate $candidate): BookCandidate
    {
        $cover = $candidate->isbn13 === null ? null : $this->covers->findByIsbn($candidate->isbn13);

        return $cover === null ? $candidate : $candidate->withCover($cover);
    }

    /** @return array<string, mixed>|null */
    private function addToQueue(?Book $book): ?array
    {
        if ($book === null) {
            return null;
        }

        return ['position' => $this->queue->add($book)->position];
    }

    /** @return array<string, mixed> */
    private function addToShopping(ChatProposal $proposal): array
    {
        $item = $this->shopping->add([
            'title' => $proposal->title,
            'author' => $proposal->author ?? '',
            'store_type' => StoreType::Online->value,
        ]);

        return ['shopping_item_id' => $item->id];
    }

    /** @return array<string, mixed>|null */
    private function markWantToRead(?Book $book): ?array
    {
        if ($book === null) {
            return null;
        }

        $this->readings->changeStatus($this->readings->readingFor($book), ReadingStatus::WantToRead);

        return [];
    }

    /** @return array<string, mixed>|null */
    private function rateBook(ChatProposal $proposal): ?array
    {
        $reading = $proposal->book?->currentReading;

        if ($reading === null) {
            return null;
        }

        $rating = (int) ($proposal->payload['rating'] ?? 0);
        $reading->update(['rating' => $rating]);

        return ['rating' => $rating];
    }

    /** @return array<string, mixed>|null */
    private function changeStatus(ChatProposal $proposal): ?array
    {
        if ($proposal->book === null) {
            return null;
        }

        $status = ReadingStatus::from((string) ($proposal->payload['status'] ?? ''));
        $this->readings->changeStatus($this->readings->readingFor($proposal->book), $status);

        return ['status' => $status->value];
    }

    /** @return array<string, mixed>|null */
    private function addNote(ChatProposal $proposal): ?array
    {
        if ($proposal->book === null) {
            return null;
        }

        $payload = $proposal->payload ?? [];
        $note = $this->notes->create([
            'book_id' => $proposal->book->id,
            'kind' => (string) $payload['note_kind'],
            'body_md' => (string) $payload['body'],
            'page' => $payload['page'] ?? null,
        ]);

        return ['note_id' => $note->id];
    }

    /**
     * A goal the user did not give keeps its current value.
     *
     * @param  array<string, mixed>  $payload
     * @return array{yearly: ?int, daily: ?int}
     */
    private function setGoal(array $payload): array
    {
        $yearly = isset($payload['yearly']) ? (int) $payload['yearly'] : $this->goals->yearly();
        $daily = isset($payload['daily']) ? (int) $payload['daily'] : $this->goals->daily();

        $this->goals->save($yearly, $daily);

        return ['yearly' => $yearly, 'daily' => $daily];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function goalDoneResult(array $payload): ?array
    {
        $yearlyUnchanged = ! isset($payload['yearly']) || $payload['yearly'] === $this->goals->yearly();
        $dailyUnchanged = ! isset($payload['daily']) || $payload['daily'] === $this->goals->daily();

        return $yearlyUnchanged && $dailyUnchanged ? [] : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function ratedResult(?Book $book, array $payload): ?array
    {
        $currentRating = $book?->currentReading?->rating;

        return $currentRating !== null && $currentRating === ($payload['rating'] ?? null) ? [] : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function statusDoneResult(?Book $book, array $payload): ?array
    {
        $currentStatus = $book?->currentReading?->status;

        return $currentStatus !== null && $currentStatus->value === ($payload['status'] ?? null) ? [] : null;
    }

    /** @return array<string, mixed>|null */
    private function queuedResult(Book $book): ?array
    {
        $item = QueueItem::query()->where('book_id', $book->id)->first();

        return $item === null ? null : ['position' => $item->position];
    }

    /** @return array<string, mixed>|null */
    private function unboughtShoppingResult(string $title): ?array
    {
        $key = Book::normalizeSearch($title);

        $item = ShoppingItem::query()
            ->whereNull('bought_at')
            ->get(['id', 'title'])
            ->first(fn (ShoppingItem $item): bool => Book::normalizeSearch($item->title) === $key);

        return $item === null ? null : ['shopping_item_id' => $item->id];
    }

    private function isPending(ChatProposal $proposal): bool
    {
        return ChatProposal::query()
            ->whereKey($proposal->id)
            ->where('status', ProposalStatus::Pending)
            ->exists();
    }
}
