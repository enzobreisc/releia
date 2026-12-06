import { router } from '@inertiajs/react';
import { Dialog, DialogList, DialogCancelButton } from '@/components/dialog';
import { useTranslation } from '@/hooks/use-translation';
import { reopen } from '@/routes/readings';
import type { ReadingHistory } from '@/types';
import { Button } from '@/components/form';
import { requestOptions } from './request-options';

/** Fix: the only path that clears the end date. */
export function CorrectDialog({
    reading,
    onClose,
}: {
    reading: ReadingHistory;
    onClose: () => void;
}) {
    const { t, shortDate, number } = useTranslation();
    const year = reading.finished_at?.slice(0, 4);

    return (
        <Dialog
            title={`## ${t('desmarcar como lido?')}`}
            onClose={onClose}
            footer={
                <>
                    <DialogCancelButton autoFocus />
                    <Button
                        onClick={() =>
                            router.post(
                                reopen(reading.id).url,
                                {},
                                {
                                    ...requestOptions,
                                    onSuccess: onClose,
                                },
                            )
                        }
                    >
                        {t('Desmarcar como lido')}
                    </Button>
                </>
            }
        >
            <p className="text-body text-secondary">
                {t('A leitura volta para Lendo, na p. :page. Isto apaga:', {
                    page: number(reading.current_page),
                })}
            </p>
            <DialogList
                items={[
                    reading.finished_at
                        ? t('a data de término (:date)', {
                              date: shortDate(reading.finished_at),
                          })
                        : t('a data de término'),
                    t('a contagem do livro nos lidos de :year', {
                        year: year ?? t('seu ano'),
                    }),
                ]}
            />
            <p className="text-caption text-muted">
                {t(
                    'Nota, resenha e sessões continuam. Para ler o livro outra vez, use "Ler de novo".',
                )}
            </p>
        </Dialog>
    );
}
