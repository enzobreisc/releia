<?php

namespace App\Http\Presenters;

use App\Enums\ProposalKind;
use App\Enums\ProposalStatus;
use App\Models\ChatConversation;
use App\Models\ChatEntry;
use App\Models\ChatProposal;
use App\Models\QueueItem;
use App\Services\Ai\Chat\ChatRole;
use App\Support\DateLabel;
use App\Support\Number;
use Illuminate\Support\Collection;

final class ChatPresenter
{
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
        $unplaced = $proposals->values();
        $queueEnd = (int) QueueItem::query()->max('position');

        foreach ($entries as $entry) {
            if ($entry->role === ChatRole::User) {
                $toolNames = [];
                $messages[] = ['role' => ChatRole::User->value, 'text' => $entry->content, 'tools' => []];

                continue;
            }

            if ($entry->role === ChatRole::Tool) {
                $toolNames[] = (string) $entry->tool_name;

                continue;
            }

            if (self::isFinalAnswer($entry)) {
                $placed = $unplaced->filter(fn (ChatProposal $proposal): bool => self::precedes($proposal, $entry))->values();
                $unplaced = $unplaced->reject(fn (ChatProposal $proposal): bool => self::precedes($proposal, $entry))->values();

                $messages[] = [
                    'role' => ChatRole::Assistant->value,
                    'text' => $entry->content,
                    'tools' => array_values(array_unique(array_map(self::toolLabel(...), $toolNames))),
                    'proposals' => $placed->map(fn (ChatProposal $proposal): array => self::proposalCard($proposal, $queueEnd))->values()->all(),
                ];
            }
        }

        return $messages;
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
            default => __('Consultando os dados'),
        };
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
            'title' => $proposal->title,
            'author' => $proposal->author,
            'detail' => self::proposalDetail($proposal, $queueEnd),
        ];
    }

    private static function proposalDetail(ChatProposal $proposal, int $queueEnd): ?string
    {
        if ($proposal->kind !== ProposalKind::AddToQueue) {
            return null;
        }

        return match ($proposal->status) {
            ProposalStatus::Pending => self::positionLabel($queueEnd + 1),
            ProposalStatus::Confirmed => isset($proposal->result['position']) ? self::positionLabel((int) $proposal->result['position']) : null,
            ProposalStatus::Discarded => null,
        };
    }

    private static function positionLabel(int $position): string
    {
        return __('posição :position', ['position' => Number::format($position)]);
    }
}
