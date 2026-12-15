<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ProposalKind;
use App\Enums\ReadingStatus;
use App\Models\Reading;

final class ProposalPayload
{
    private const INVALID_SENTENCE = 'Diga qual livro e qual ação.';

    private const INVALID_RATING_SENTENCE = 'A nota vai de '.Reading::MIN_RATING.' a '.Reading::MAX_RATING.'.';

    private const INVALID_STATUS_SENTENCE = 'Diga o novo status: lendo, lido ou abandonado.';

    /** Want to read has its own action, mark_want_to_read. */
    private const CHANGEABLE_STATUSES = [ReadingStatus::Reading, ReadingStatus::Read, ReadingStatus::Abandoned];

    /** @return array<string, mixed>|null the validated payload, or null when its values are invalid */
    public static function fromArguments(ProposalKind $kind, ToolArguments $arguments): ?array
    {
        return match ($kind) {
            ProposalKind::RateBook => self::ratingPayload($arguments),
            ProposalKind::ChangeStatus => self::statusPayload($arguments),
            ProposalKind::AddToQueue,
            ProposalKind::AddToShopping,
            ProposalKind::MarkWantToRead,
            ProposalKind::SaveSuggestion => [],
        };
    }

    /**
     * Checks a stored payload again before it is written, since the row can be edited outside the assistant.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function isValid(ProposalKind $kind, array $payload): bool
    {
        return match ($kind) {
            ProposalKind::RateBook => self::isRating($payload['rating'] ?? null),
            ProposalKind::ChangeStatus => self::changeableStatus($payload['status'] ?? null) instanceof ReadingStatus,
            ProposalKind::AddToQueue,
            ProposalKind::AddToShopping,
            ProposalKind::MarkWantToRead,
            ProposalKind::SaveSuggestion => true,
        };
    }

    public static function invalidSentence(ProposalKind $kind): string
    {
        return match ($kind) {
            ProposalKind::RateBook => self::INVALID_RATING_SENTENCE,
            ProposalKind::ChangeStatus => self::INVALID_STATUS_SENTENCE,
            ProposalKind::AddToQueue,
            ProposalKind::AddToShopping,
            ProposalKind::MarkWantToRead,
            ProposalKind::SaveSuggestion => self::INVALID_SENTENCE,
        };
    }

    /** @return list<string> */
    public static function changeableStatusValues(): array
    {
        return array_map(fn (ReadingStatus $status): string => $status->value, self::CHANGEABLE_STATUSES);
    }

    /** @return array<string, mixed>|null */
    private static function ratingPayload(ToolArguments $arguments): ?array
    {
        $rating = $arguments->integer('rating', Reading::MIN_RATING, Reading::MAX_RATING);

        return $rating === null ? null : ['rating' => $rating];
    }

    /** @return array<string, mixed>|null */
    private static function statusPayload(ToolArguments $arguments): ?array
    {
        $status = self::changeableStatus($arguments->text('status'));

        return $status instanceof ReadingStatus ? ['status' => $status->value] : null;
    }

    private static function isRating(mixed $rating): bool
    {
        return is_int($rating) && $rating >= Reading::MIN_RATING && $rating <= Reading::MAX_RATING;
    }

    private static function changeableStatus(mixed $value): ?ReadingStatus
    {
        $status = is_string($value) ? ReadingStatus::tryFrom($value) : null;

        return in_array($status, self::CHANGEABLE_STATUSES, true) ? $status : null;
    }
}
