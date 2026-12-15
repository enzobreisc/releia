import type { ReactNode } from 'react';
import { pendingQuestionOf } from '@/lib/assistant';
import type { AssistantTurn, ChatMessage } from '@/types';
import { AssistantMessage } from './assistant-message';
import { RunningTurn } from './running-turn';
import { UserBubble } from './user-bubble';

export function Thread({
    messages,
    turn,
    children,
}: {
    messages: ChatMessage[];
    turn: AssistantTurn;
    children?: ReactNode;
}) {
    const pendingQuestion = pendingQuestionOf(turn, messages);

    return (
        <div className="flex flex-col gap-7">
            {messages.map((message, index) =>
                message.role === 'user' ? (
                    <UserBubble key={index} text={message.text} />
                ) : (
                    <AssistantMessage
                        key={index}
                        text={message.text}
                        tools={message.tools}
                        books={message.books}
                        proposals={message.proposals}
                    />
                ),
            )}
            {turn.status === 'running' && (
                <RunningTurn
                    question={pendingQuestion}
                    steps={turn.steps}
                    partial={turn.partial}
                />
            )}
            {children}
        </div>
    );
}
