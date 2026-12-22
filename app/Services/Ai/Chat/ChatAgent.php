<?php

namespace App\Services\Ai\Chat;

use App\Models\Book;
use App\Services\Ai\Chat\Tools\ToolRegistry;
use Illuminate\Support\Carbon;

final class ChatAgent
{
    private const MAX_ROUNDS = 5;

    private const TWO_PASS_CONFIG_KEY = 'services.ollama.two_pass';

    public function __construct(
        private ChatModel $model,
        private ToolRegistry $tools,
        private ConversationWindow $window,
        private int $maxSeconds = ChatTimeBudget::AGENT_SECONDS,
    ) {}

    /** @param list<ChatMessage> $history the conversation so far WITHOUT the system message, ending with the new user message */
    public function reply(array $history, AgentProgress $progress = new NullAgentProgress, ?Book $openBook = null): AgentResult
    {
        $deadline = microtime(true) + $this->maxSeconds;
        $definitions = $this->tools->definitions();
        $produced = [];

        try {
            for ($round = 0; $round < self::MAX_ROUNDS; $round++) {
                if (microtime(true) >= $deadline) {
                    return $this->resultOf(AgentOutcome::TimedOut, $produced);
                }

                $reply = $this->model->reply(
                    $this->conversationFor($history, $produced, $openBook),
                    $this->toolsForRound($round, $definitions),
                    $progress->textStreamed(...),
                );

                if (! $reply->hasToolCalls()) {
                    return $this->answer($this->composeFinalAnswer($history, $reply, $produced, $progress, $openBook), $produced);
                }

                if ($this->repeatsEarlierCalls($reply->toolCalls, $produced)) {
                    return $this->answer($this->replyWithoutTools($history, $produced, $progress, $openBook), $produced);
                }

                $produced = $this->runCalls($reply, $produced, $progress);
            }
        } catch (ChatModelUnavailable $exception) {
            return $this->resultOf(AgentOutcome::ModelUnavailable, $produced, $exception->availability);
        } catch (ChatModelTimedOut) {
            return $this->resultOf(AgentOutcome::TimedOut, $produced);
        } catch (ChatModelRequestFailed $exception) {
            report($exception);

            return $this->resultOf(AgentOutcome::RequestFailed, $produced);
        }

        return $this->resultOf(AgentOutcome::NoAnswer, $produced);
    }

    /**
     * The last round gets no tools, so the model answers with what it found instead of ending without an answer.
     *
     * @param  list<ToolDefinition>  $definitions
     * @return list<ToolDefinition>
     */
    private function toolsForRound(int $round, array $definitions): array
    {
        return $round === self::MAX_ROUNDS - 1 ? [] : $definitions;
    }

    /**
     * @param  list<ChatMessage>  $history
     * @param  list<ChatMessage>  $produced
     * @return list<ChatMessage>
     */
    private function conversationFor(array $history, array $produced, ?Book $openBook): array
    {
        return [ChatSystemPrompt::for(Carbon::now(), null, $openBook), ...$this->window->fit([...$history, ...$produced])];
    }

    /**
     * @param  list<ChatMessage>  $history
     * @param  list<ChatMessage>  $produced
     */
    private function replyWithoutTools(array $history, array $produced, AgentProgress $progress, ?Book $openBook): ChatReply
    {
        return $this->model->reply($this->conversationFor($history, $produced, $openBook), [], $progress->textStreamed(...));
    }

    /**
     * In two-pass mode the draft written after tool results is replaced by a reply made without tools.
     *
     * @param  list<ChatMessage>  $history
     * @param  list<ChatMessage>  $produced
     */
    private function composeFinalAnswer(array $history, ChatReply $draft, array $produced, AgentProgress $progress, ?Book $openBook): ChatReply
    {
        if ($produced === [] || ! $this->isTwoPassEnabled()) {
            return $draft;
        }

        $final = $this->replyWithoutTools($history, $produced, $progress, $openBook);

        return trim($final->content) === '' ? $draft : $final;
    }

    private function isTwoPassEnabled(): bool
    {
        return (bool) config(self::TWO_PASS_CONFIG_KEY, false);
    }

    /** @param list<ChatMessage> $produced */
    private function answer(ChatReply $reply, array $produced): AgentResult
    {
        $content = trim($reply->content);

        if ($content === '') {
            return $this->resultOf(AgentOutcome::NoAnswer, $produced);
        }

        return new AgentResult(
            outcome: AgentOutcome::Answered,
            answer: $content,
            newMessages: [...$produced, ChatMessage::assistant($content)],
            toolsUsed: $this->toolsUsedIn($produced),
        );
    }

    /** @param list<ChatMessage> $produced */
    private function resultOf(AgentOutcome $outcome, array $produced, ?ChatModelAvailability $availability = null): AgentResult
    {
        return new AgentResult(
            outcome: $outcome,
            newMessages: $produced,
            toolsUsed: $this->toolsUsedIn($produced),
            availability: $availability,
        );
    }

    /**
     * @param  list<ChatMessage>  $produced
     * @return list<ChatMessage>
     */
    private function runCalls(ChatReply $reply, array $produced, AgentProgress $progress): array
    {
        $produced[] = $reply->toMessage();

        foreach ($reply->toolCalls as $call) {
            $progress->toolStarted($call);
            $produced[] = ChatMessage::toolResult($call->name, $this->tools->execute($call));
        }

        return $produced;
    }

    /**
     * Repeating a call is only a loop when every call of the round was already made; a partial repeat still runs.
     *
     * @param  list<ToolCall>  $calls
     * @param  list<ChatMessage>  $produced
     */
    private function repeatsEarlierCalls(array $calls, array $produced): bool
    {
        $earlier = $this->signaturesIn($produced);

        return array_all($calls, fn (ToolCall $call): bool => in_array($this->signatureOf($call), $earlier, true));
    }

    /**
     * @param  list<ChatMessage>  $messages
     * @return list<string>
     */
    private function signaturesIn(array $messages): array
    {
        $signatures = [];

        foreach ($messages as $message) {
            foreach ($message->toolCalls as $call) {
                $signatures[] = $this->signatureOf($call);
            }
        }

        return $signatures;
    }

    private function signatureOf(ToolCall $call): string
    {
        return json_encode([$call->name, $call->arguments], JSON_THROW_ON_ERROR);
    }

    /**
     * @param  list<ChatMessage>  $messages
     * @return list<string>
     */
    private function toolsUsedIn(array $messages): array
    {
        $toolMessages = array_filter($messages, fn (ChatMessage $message): bool => $message->role === ChatRole::Tool);

        return array_values(array_unique(array_map(
            fn (ChatMessage $message): string => (string) $message->toolName,
            $toolMessages,
        )));
    }
}
