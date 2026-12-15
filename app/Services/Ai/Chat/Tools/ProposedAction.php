<?php

namespace App\Services\Ai\Chat\Tools;

use App\Enums\ProposalKind;

final readonly class ProposedAction
{
    private const MAX_TITLE_LENGTH = 150;

    /** @param array<string, mixed> $payload */
    public function __construct(
        public ProposalKind $kind,
        public string $title,
        public ?string $author,
        public array $payload = [],
    ) {}

    public static function fromArguments(ToolArguments $arguments): ?self
    {
        $kind = $arguments->oneOf('kind', ProposalKind::values());

        if ($kind === null) {
            return null;
        }

        $proposalKind = ProposalKind::from($kind);

        if ($proposalKind === ProposalKind::SetGoal) {
            return new self($proposalKind, '', null);
        }

        $title = $arguments->text('title', self::MAX_TITLE_LENGTH);

        if ($title === null) {
            return null;
        }

        return new self($proposalKind, $title, $arguments->text('author'));
    }

    /** @param array<string, mixed> $payload */
    public function withPayload(array $payload): self
    {
        return new self($this->kind, $this->title, $this->author, $payload);
    }
}
