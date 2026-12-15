<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\NoteKind;
use App\Enums\ProposalKind;
use App\Enums\ReadingStatus;
use App\Http\Requests\InputLimits;
use App\Models\Reading;

final class ProposalPayload
{
    private const INVALID_SENTENCE = 'Diga qual livro e qual ação.';

    private const INVALID_RATING_SENTENCE = 'A nota vai de '.Reading::MIN_RATING.' a '.Reading::MAX_RATING.'.';

    private const INVALID_STATUS_SENTENCE = 'Diga o novo status: lendo, lido ou abandonado.';

    private const INVALID_NOTE_SENTENCE = 'Diga o texto da nota.';

    private const INVALID_GOAL_SENTENCE = 'Diga a meta: livros por ano e/ou páginas por dia, de '.InputLimits::YEARLY_GOAL_MIN.' a '.InputLimits::YEARLY_GOAL_MAX.' livros e de '.InputLimits::DAILY_GOAL_MIN.' a '.InputLimits::DAILY_GOAL_MAX.' páginas.';

    /** Want to read has its own action, mark_want_to_read. */
    private const CHANGEABLE_STATUSES = [ReadingStatus::Reading, ReadingStatus::Read, ReadingStatus::Abandoned];

    /** @return array<string, mixed>|null the validated payload, or null when its values are invalid */
    public static function fromArguments(ProposalKind $kind, ToolArguments $arguments): ?array
    {
        return match ($kind) {
            ProposalKind::RateBook => self::ratingPayload($arguments),
            ProposalKind::ChangeStatus => self::statusPayload($arguments),
            ProposalKind::AddNote => self::notePayload($arguments),
            ProposalKind::SetGoal => self::goalPayload($arguments),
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
            ProposalKind::AddNote => self::isNote($payload),
            ProposalKind::SetGoal => self::isGoal($payload),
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
            ProposalKind::AddNote => self::INVALID_NOTE_SENTENCE,
            ProposalKind::SetGoal => self::INVALID_GOAL_SENTENCE,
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

    /** @return array<string, mixed>|null */
    private static function notePayload(ToolArguments $arguments): ?array
    {
        $body = $arguments->text('note', InputLimits::NOTE_BODY_MAX + 1);
        $noteKind = $arguments->has('note_kind')
            ? $arguments->oneOf('note_kind', self::noteKindValues())
            : NoteKind::Reflection->value;
        $page = $arguments->integer('page', InputLimits::NOTE_PAGE_MIN, InputLimits::NOTE_PAGE_MAX);

        if ($body === null || mb_strlen($body) > InputLimits::NOTE_BODY_MAX || $noteKind === null) {
            return null;
        }

        if (self::isSentButInvalid($arguments, 'page', $page)) {
            return null;
        }

        return ['body' => $body, 'note_kind' => $noteKind, 'page' => $page];
    }

    /**
     * Only the goals the user gave are kept, so a goal left out keeps its current value.
     *
     * @return array<string, int>|null
     */
    private static function goalPayload(ToolArguments $arguments): ?array
    {
        $yearly = $arguments->integer('yearly_goal', InputLimits::YEARLY_GOAL_MIN, InputLimits::YEARLY_GOAL_MAX);
        $daily = $arguments->integer('daily_goal', InputLimits::DAILY_GOAL_MIN, InputLimits::DAILY_GOAL_MAX);

        if (self::isSentButInvalid($arguments, 'yearly_goal', $yearly) || self::isSentButInvalid($arguments, 'daily_goal', $daily)) {
            return null;
        }

        $goal = array_filter(['yearly' => $yearly, 'daily' => $daily], fn (?int $value): bool => $value !== null);

        return $goal === [] ? null : $goal;
    }

    private static function isSentButInvalid(ToolArguments $arguments, string $key, ?int $value): bool
    {
        return $arguments->has($key) && $value === null;
    }

    /** @param array<string, mixed> $payload */
    private static function isNote(array $payload): bool
    {
        $body = $payload['body'] ?? null;

        return is_string($body)
            && trim($body) !== ''
            && mb_strlen($body) <= InputLimits::NOTE_BODY_MAX
            && in_array($payload['note_kind'] ?? null, self::noteKindValues(), true)
            && self::isNotePage($payload['page'] ?? null);
    }

    private static function isNotePage(mixed $page): bool
    {
        return $page === null || self::isInRange($page, InputLimits::NOTE_PAGE_MIN, InputLimits::NOTE_PAGE_MAX);
    }

    /** @param array<string, mixed> $payload */
    private static function isGoal(array $payload): bool
    {
        $yearly = $payload['yearly'] ?? null;
        $daily = $payload['daily'] ?? null;

        if ($yearly === null && $daily === null) {
            return false;
        }

        return ($yearly === null || self::isInRange($yearly, InputLimits::YEARLY_GOAL_MIN, InputLimits::YEARLY_GOAL_MAX))
            && ($daily === null || self::isInRange($daily, InputLimits::DAILY_GOAL_MIN, InputLimits::DAILY_GOAL_MAX));
    }

    private static function isRating(mixed $rating): bool
    {
        return self::isInRange($rating, Reading::MIN_RATING, Reading::MAX_RATING);
    }

    private static function isInRange(mixed $value, int $min, int $max): bool
    {
        return is_int($value) && $value >= $min && $value <= $max;
    }

    /** @return list<string> */
    public static function noteKindValues(): array
    {
        return array_map(fn (NoteKind $kind): string => $kind->value, NoteKind::cases());
    }

    private static function changeableStatus(mixed $value): ?ReadingStatus
    {
        $status = is_string($value) ? ReadingStatus::tryFrom($value) : null;

        return in_array($status, self::CHANGEABLE_STATUSES, true) ? $status : null;
    }
}
