import { useState } from 'react';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { ConversationCard } from '@/types';
import { ConversationsSheet } from './conversations-sheet';

export function ConversationsSheetButton({
    conversations,
    activeConversationId,
}: {
    conversations: ConversationCard[];
    activeConversationId?: number | null;
}) {
    const { t } = useTranslation();
    const [isOpen, setOpen] = useState(false);

    return (
        <>
            <Button
                variant="secondary"
                size="sm"
                className="xl:hidden"
                aria-haspopup="dialog"
                aria-expanded={isOpen}
                onClick={() => setOpen(true)}
            >
                {t('Conversas')}
            </Button>
            {isOpen && (
                <ConversationsSheet
                    conversations={conversations}
                    activeConversationId={activeConversationId}
                    onClose={() => setOpen(false)}
                />
            )}
        </>
    );
}
