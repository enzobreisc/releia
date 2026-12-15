import { Link } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { show } from '@/routes/assistant';
import type { ConversationCard } from '@/types';

export function ConversationList({
    conversations,
    activeConversationId,
    onNavigate,
}: {
    conversations: ConversationCard[];
    activeConversationId?: number | null;
    onNavigate?: () => void;
}) {
    const { t } = useTranslation();

    if (conversations.length === 0) {
        return (
            <p className="px-2.5 text-caption text-muted">
                {t('Nenhuma conversa ainda.')}
            </p>
        );
    }

    return (
        <ul className="flex flex-col gap-px">
            {conversations.map((conversation) => {
                const isActive = conversation.id === activeConversationId;

                return (
                    <li key={conversation.id}>
                        <Link
                            href={show.url(conversation.id)}
                            onClick={onNavigate}
                            aria-current={isActive ? 'page' : undefined}
                            className={cn(
                                'flex items-center justify-between gap-2 rounded-sm px-2.5 py-1.5',
                                isActive ? 'bg-active' : 'hover:bg-active/60',
                            )}
                        >
                            <span
                                className={cn(
                                    'min-w-0 truncate text-caption',
                                    isActive
                                        ? 'font-bold text-white'
                                        : 'font-semibold text-nav',
                                )}
                            >
                                {conversation.title}
                            </span>
                            <span className="shrink-0 font-mono text-label text-faint">
                                {conversation.updated_at}
                            </span>
                        </Link>
                    </li>
                );
            })}
        </ul>
    );
}
