<?php

namespace App\Jobs;

use App\Models\ChatConversation;
use App\Services\Ai\Chat\AgentOutcome;
use App\Services\Ai\Chat\AssistantChat;
use App\Services\Ai\Chat\AssistantTurnTracker;
use App\Services\Ai\Chat\ChatTimeBudget;
use App\Services\Ai\Chat\ChatTurnContext;
use App\Services\Ai\Chat\TrackedProgress;
use App\Services\ChatProposalService;
use App\Services\LocaleService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Throwable;

final class RunAssistantTurn implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 1;

    public int $timeout = ChatTimeBudget::JOB_SECONDS;

    public function __construct(
        public readonly int $conversationId,
        public readonly string $text,
        public readonly int $latestProposalId,
    ) {}

    public function handle(AssistantChat $chat, AssistantTurnTracker $tracker, ChatTurnContext $context, ChatProposalService $proposals): void
    {
        $conversation = ChatConversation::find($this->conversationId);

        if ($conversation === null) {
            return;
        }

        app(LocaleService::class)->applyStored();
        $context->start($conversation, $this->latestProposalId);
        $result = $chat->send($conversation, $this->text, new TrackedProgress($tracker, $conversation));

        if ($result->outcome !== AgentOutcome::Answered) {
            $proposals->deletePendingAfter($conversation, $context->latestProposalId());
        }

        $tracker->finish($conversation, $result->outcome, $result->availability);
    }

    public function failed(Throwable $exception): void
    {
        $conversation = ChatConversation::find($this->conversationId);

        if ($conversation === null) {
            return;
        }

        app(ChatProposalService::class)->deletePendingAfter($conversation, $this->latestProposalId);
        app(AssistantTurnTracker::class)->fail($conversation);
    }
}
