<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ProposalKind;

final class ProposalPayload
{
    private const INVALID_SENTENCE = 'Diga qual livro e qual ação.';

    /** @return array<string, mixed>|null the validated payload, or null when its values are invalid */
    public static function fromArguments(ProposalKind $kind, ToolArguments $arguments): ?array
    {
        return match ($kind) {
            ProposalKind::AddToQueue,
            ProposalKind::AddToShopping,
            ProposalKind::MarkWantToRead,
            ProposalKind::SaveSuggestion => [],
        };
    }

    public static function invalidSentence(ProposalKind $kind): string
    {
        return match ($kind) {
            ProposalKind::AddToQueue,
            ProposalKind::AddToShopping,
            ProposalKind::MarkWantToRead,
            ProposalKind::SaveSuggestion => self::INVALID_SENTENCE,
        };
    }
}
