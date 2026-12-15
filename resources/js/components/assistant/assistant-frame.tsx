import type { ReactNode } from 'react';
import type { ConversationCard } from '@/types';
import { ConversationsRail } from './conversations-rail';

export function AssistantFrame({
    conversations,
    activeConversationId,
    children,
}: {
    conversations: ConversationCard[];
    activeConversationId?: number | null;
    children: ReactNode;
}) {
    return (
        <div className="flex flex-1 items-start">
            <ConversationsRail
                conversations={conversations}
                activeConversationId={activeConversationId}
            />
            <div className="flex min-w-0 flex-1 flex-col self-stretch xl:border-l xl:border-border xl:pl-8">
                {children}
            </div>
        </div>
    );
}
