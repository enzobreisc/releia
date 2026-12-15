import type { ReactNode } from 'react';
import { PageHeader } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { ConversationCard } from '@/types';
import { ConversationsRail } from './conversations-rail';

export function AssistantFrame({
    conversations,
    activeConversationId,
    actions,
    hasHeader = true,
    children,
}: {
    conversations: ConversationCard[];
    activeConversationId?: number | null;
    actions?: ReactNode;
    hasHeader?: boolean;
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <div className={cn('flex items-start gap-10', !hasHeader && 'flex-1')}>
            <ConversationsRail
                conversations={conversations}
                activeConversationId={activeConversationId}
            />
            <div
                className={cn(
                    'flex min-w-0 flex-1 flex-col gap-8',
                    !hasHeader && 'self-stretch',
                )}
            >
                {hasHeader ? (
                    <PageHeader
                        title={t('Assistente')}
                        description={t(
                            'Pergunte sobre o que você leu, anotou e quer ler',
                        )}
                        actions={actions}
                    />
                ) : (
                    <div className="flex justify-end md:hidden">{actions}</div>
                )}
                {children}
            </div>
        </div>
    );
}
