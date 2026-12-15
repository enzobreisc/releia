<?php

namespace App\Http\Controllers;

use App\Enums\ProposalKind;
use App\Http\Requests\ProposalSelectionRequest;
use App\Models\ChatProposal;
use App\Services\ChatProposalService;
use App\Support\Toast;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;

class AssistantProposalController extends Controller
{
    public function __construct(private readonly ChatProposalService $proposals) {}

    public function confirm(ProposalSelectionRequest $request): RedirectResponse
    {
        $pending = $request->pendingProposals();

        if ($pending->isEmpty()) {
            return back();
        }

        $confirmed = $this->proposals->confirmMany($request->ids());

        if ($confirmed->isEmpty()) {
            Toast::error($this->refusedTitle($pending));

            return back();
        }

        Toast::success($this->confirmedTitle($confirmed));

        return back();
    }

    public function discard(ProposalSelectionRequest $request): RedirectResponse
    {
        $this->proposals->discardMany($request->ids());

        return back();
    }

    /** @param Collection<int, ChatProposal> $pending the proposals as they were before confirming */
    private function refusedTitle(Collection $pending): string
    {
        $reasons = $pending->map(fn (ChatProposal $proposal): mixed => $proposal->refresh()->result['reason'] ?? null);

        return $reasons->contains(ChatProposalService::REASON_NO_LONGER_APPLICABLE)
            ? __('Essa proposta não vale mais.')
            : __('Não foi possível confirmar: o livro não existe mais.');
    }

    /** @param Collection<int, ChatProposal> $confirmed */
    private function confirmedTitle(Collection $confirmed): string
    {
        return match ($confirmed->count() === 1 ? $confirmed->first()?->kind : null) {
            ProposalKind::AddToQueue => __('Adicionado à fila.'),
            ProposalKind::AddToShopping => __('Adicionado às compras.'),
            ProposalKind::MarkWantToRead => __('Marcado como quero ler.'),
            ProposalKind::SaveSuggestion => __('Salvo nas sugestões.'),
            ProposalKind::RateBook => __('Nota salva.'),
            ProposalKind::ChangeStatus => __('Status atualizado.'),
            ProposalKind::AddNote => __('Nota adicionada.'),
            ProposalKind::SetGoal => __('Meta atualizada.'),
            default => __('Propostas confirmadas.'),
        };
    }
}
