<?php

namespace App\Http\Requests;

use App\Enums\ProposalStatus;
use App\Models\ChatProposal;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProposalSelectionRequest extends FormRequest
{
    private const MAX_SELECTION = 10;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_SELECTION],
            'ids.*' => ['integer', 'distinct', Rule::exists(ChatProposal::class, 'id')],
        ];
    }

    /** @return list<int> */
    public function ids(): array
    {
        /** @var list<int> $ids */
        $ids = $this->validated('ids');

        return $ids;
    }

    /**
     * @return Collection<int, ChatProposal>
     */
    public function pendingProposals(): Collection
    {
        return ChatProposal::query()
            ->whereKey($this->ids())
            ->where('status', ProposalStatus::Pending)
            ->orderBy('id')
            ->get();
    }
}
