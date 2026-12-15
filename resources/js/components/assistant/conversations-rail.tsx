import { Link } from '@inertiajs/react';
import { buttonClass } from '@/components/form';
import { PlusIcon } from '@/components/icons';
import { useTranslation } from '@/hooks/use-translation';
import { index as assistantIndex } from '@/routes/assistant';
import type { ConversationCard } from '@/types';
import { ConversationList } from './conversation-list';

export function ConversationsRail({
    conversations,
    activeConversationId,
}: {
    conversations: ConversationCard[];
    activeConversationId?: number | null;
}) {
    const { t } = useTranslation();

    return (
        <aside
            aria-label={t('Conversas')}
            className="sticky top-0 hidden w-65 shrink-0 flex-col gap-2 pr-6 xl:flex"
        >
            <div className="flex items-center justify-between gap-2 pl-2.5">
                <span className="section-label">{t('Conversas')}</span>
                <Link
                    href={assistantIndex.url()}
                    aria-label={t('Nova conversa')}
                    title={t('Nova conversa')}
                    className={buttonClass({
                        variant: 'secondary',
                        size: 'sm',
                        className: 'size-8 px-0',
                    })}
                >
                    <PlusIcon strokeWidth={2} />
                </Link>
            </div>
            <ConversationList
                conversations={conversations}
                activeConversationId={activeConversationId}
            />
        </aside>
    );
}
