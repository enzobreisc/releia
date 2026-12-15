import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/form';
import { DialogCancelButton, Dialog } from '@/components/dialog';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/assistant';

export function DeleteConversation({
    conversationId,
}: {
    conversationId: number;
}) {
    const { t } = useTranslation();
    const [isOpen, setOpen] = useState(false);

    return (
        <>
            <Button variant="text" size="sm" onClick={() => setOpen(true)}>
                {t('Excluir conversa')}
            </Button>
            {isOpen && (
                <Dialog
                    title={t('Excluir conversa?')}
                    onClose={() => setOpen(false)}
                    footer={
                        <>
                            <DialogCancelButton autoFocus />
                            <Button
                                variant="danger"
                                onClick={() =>
                                    router.delete(destroy.url(conversationId))
                                }
                            >
                                {t('Excluir')}
                            </Button>
                        </>
                    }
                >
                    <p className="text-body text-secondary">
                        {t(
                            'A conversa some daqui. Seus livros, notas e leituras não são alterados.',
                        )}
                    </p>
                </Dialog>
            )}
        </>
    );
}
