<?php

namespace App\Enums;

enum ProposalKind: string
{
    case AddToQueue = 'add_to_queue';
    case AddToShopping = 'add_to_shopping';
    case MarkWantToRead = 'mark_want_to_read';
    case SaveSuggestion = 'save_suggestion';
    case RateBook = 'rate_book';
    case ChangeStatus = 'change_status';
    case AddNote = 'add_note';
    case SetGoal = 'set_goal';

    public function label(): string
    {
        return match ($this) {
            self::AddToQueue => __('Adicionar à fila'),
            self::AddToShopping => __('Adicionar à lista de compras'),
            self::MarkWantToRead => __('Marcar como quero ler'),
            self::SaveSuggestion => __('Salvar como sugestão'),
            self::RateBook => __('Avaliar livro'),
            self::ChangeStatus => __('Mudar o status de leitura'),
            self::AddNote => __('Adicionar nota'),
            self::SetGoal => __('Definir meta de leitura'),
        };
    }

    /**
     * Decided by the book's current reading status alone: a book being read or already read cannot go back
     * to "want to read", only a read or abandoned book can be rated, and a read book stays read.
     */
    public function isApplicableTo(?ReadingStatus $readingStatus): bool
    {
        return match ($this) {
            self::AddToQueue, self::AddToShopping, self::SaveSuggestion, self::AddNote, self::SetGoal => true,
            self::MarkWantToRead => ! in_array($readingStatus, [ReadingStatus::Reading, ReadingStatus::Read], true),
            self::RateBook => in_array($readingStatus, [ReadingStatus::Read, ReadingStatus::Abandoned], true),
            self::ChangeStatus => $readingStatus !== ReadingStatus::Read,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $kind) => $kind->value, self::cases());
    }
}
