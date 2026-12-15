<?php

namespace App\Enums;

enum ProposalKind: string
{
    case AddToQueue = 'add_to_queue';
    case AddToShopping = 'add_to_shopping';
    case MarkWantToRead = 'mark_want_to_read';
    case SaveSuggestion = 'save_suggestion';

    public function label(): string
    {
        return match ($this) {
            self::AddToQueue => __('Adicionar à fila'),
            self::AddToShopping => __('Adicionar à lista de compras'),
            self::MarkWantToRead => __('Marcar como quero ler'),
            self::SaveSuggestion => __('Salvar como sugestão'),
        };
    }

    /** A book already being read or already read cannot be proposed to go back to "want to read". */
    public function isApplicableTo(?ReadingStatus $readingStatus): bool
    {
        return match ($this) {
            self::AddToQueue, self::AddToShopping, self::SaveSuggestion => true,
            self::MarkWantToRead => ! in_array($readingStatus, [ReadingStatus::Reading, ReadingStatus::Read], true),
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $kind) => $kind->value, self::cases());
    }
}
