import { router } from '@inertiajs/react';
import { MenuItem, MenuSeparator, MoreMenu } from '@/components/menu';
import type { Status } from '@/components/status';
import type { DialogState } from '@/hooks/use-book-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { shopping as shoppingRoute } from '@/routes/books';
import { destroy as destroySpine } from '@/routes/spines';
import type { ReadingHistory } from '@/types';

export function BookMenu({
    bookId,
    hasSpine,
    status,
    current,
    canMoveToShopping,
    onOpenDialog,
    onEdit,
}: {
    bookId: number;
    hasSpine: boolean;
    status: Status;
    current: ReadingHistory | null;
    canMoveToShopping: boolean;
    onOpenDialog: (dialog: DialogState) => void;
    onEdit: () => void;
}) {
    const { t } = useTranslation();

    return (
        <MoreMenu triggerClassName="size-12 text-title font-display text-text inset-ring inset-ring-strong">
            {(closeMenu) => (
                <>
                    <MenuItem
                        onClick={() => {
                            closeMenu();
                            onEdit();
                        }}
                        shortcut="⌘E"
                    >
                        {t('Editar dados do livro')}
                    </MenuItem>
                    {current && status !== 'want_to_read' && (
                        <MenuItem
                            onClick={() => {
                                closeMenu();
                                onOpenDialog({
                                    kind: 'dates',
                                    reading: current,
                                });
                            }}
                        >
                            {t('Editar datas da leitura')}
                        </MenuItem>
                    )}
                    {canMoveToShopping && (
                        <MenuItem
                            onClick={() => {
                                closeMenu();
                                router.post(shoppingRoute.url(bookId));
                            }}
                        >
                            {t('Mover para compras')}
                        </MenuItem>
                    )}
                    {status === 'read' && (
                        <MenuItem
                            onClick={() => {
                                closeMenu();
                                onOpenDialog({ kind: 'correct' });
                            }}
                        >
                            {t('Desmarcar como lido…')}
                        </MenuItem>
                    )}
                    <MenuItem
                        onClick={() => {
                            closeMenu();
                            onOpenDialog({ kind: 'spine' });
                        }}
                    >
                        {hasSpine ? t('Trocar foto') : t('Escanear lombada')}
                    </MenuItem>
                    {hasSpine && (
                        <MenuItem
                            onClick={() => {
                                closeMenu();
                                router.delete(destroySpine(bookId).url, {
                                    preserveScroll: true,
                                });
                            }}
                        >
                            {t('Voltar à lombada desenhada')}
                        </MenuItem>
                    )}
                    <MenuSeparator />
                    <MenuItem
                        danger
                        onClick={() => {
                            closeMenu();
                            onOpenDialog({ kind: 'remove' });
                        }}
                    >
                        {t('Excluir livro…')}
                    </MenuItem>
                </>
            )}
        </MoreMenu>
    );
}
