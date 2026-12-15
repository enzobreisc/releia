import { Link } from '@inertiajs/react';
import { useEffect } from 'react';
import { buttonClass, IconButton } from '@/components/form';
import { CloseIcon } from '@/components/icons';
import { useTranslation } from '@/hooks/use-translation';
import { index as assistantIndex } from '@/routes/assistant';
import type { ConversationCard } from '@/types';
import { ConversationList } from './conversation-list';

export function ConversationsSheet({
    conversations,
    activeConversationId,
    onClose,
}: {
    conversations: ConversationCard[];
    activeConversationId?: number | null;
    onClose: () => void;
}) {
    const { t } = useTranslation();

    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            if (event.key === 'Escape') {
                onClose();
            }
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [onClose]);

    return (
        <div
            className="fixed inset-0 z-50 flex items-end scrim md:hidden"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div
                role="dialog"
                aria-modal="true"
                aria-label={t('Conversas')}
                className="flex max-h-[85dvh] w-full flex-col gap-4 overflow-y-auto rounded-t-md border-t border-strong bg-elevated px-4.5 pt-3 pb-7"
            >
                <span
                    aria-hidden="true"
                    className="mx-auto h-1 w-10 rounded-full bg-strong"
                />
                <div className="flex items-center justify-between gap-4">
                    <h2 className="font-display text-title font-extrabold">
                        {t('Conversas')}
                    </h2>
                    <IconButton
                        label={t('Fechar')}
                        variant="plain"
                        autoFocus
                        onClick={onClose}
                    >
                        <CloseIcon width={18} height={18} />
                    </IconButton>
                </div>
                <Link
                    href={assistantIndex.url()}
                    onClick={onClose}
                    className={buttonClass({
                        variant: 'secondary',
                        size: 'sm',
                        className: 'self-start',
                    })}
                >
                    {t('Nova conversa')}
                </Link>
                <ConversationList
                    conversations={conversations}
                    activeConversationId={activeConversationId}
                    onNavigate={onClose}
                />
            </div>
        </div>
    );
}
