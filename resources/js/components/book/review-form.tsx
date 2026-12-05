import { useForm } from '@inertiajs/react';
import { useEffect } from 'react';
import type { FormEvent } from 'react';
import { Button, Textarea } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { reading as readingRoute } from '@/routes/books';

export function ReviewForm({
    bookId,
    review,
    label,
    onCancel,
    onSaved,
}: {
    bookId: number;
    review: string;
    label: string;
    onCancel: () => void;
    onSaved: () => void;
}) {
    const { t } = useTranslation();
    const form = useForm({ review });

    function save(event?: FormEvent) {
        event?.preventDefault();

        if (!form.isDirty || form.processing) {
            return;
        }

        form.submit(readingRoute(bookId), {
            preserveScroll: true,
            onSuccess: () => {
                form.setDefaults();
                onSaved();
            },
        });
    }

    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            if (event.metaKey && event.key.toLowerCase() === 's') {
                event.preventDefault();
                save();
            }
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    });

    return (
        <form onSubmit={save} className="flex flex-col gap-3">
            <label
                htmlFor="review"
                className="text-caption font-bold text-muted"
            >
                {t('Resenha da :ordinal leitura · cada leitura tem a sua', {
                    ordinal: label,
                })}
            </label>
            <Textarea
                id="review"
                autoFocus
                value={form.data.review}
                onChange={(event) => form.setData('review', event.target.value)}
                placeholder={t(
                    'O que você achou do livro? Ideias, trechos, impressões.',
                )}
                className="min-h-44 p-5"
            />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <span
                    className={cn(
                        'text-caption',
                        form.isDirty ? 'text-warn' : 'text-muted',
                    )}
                >
                    {form.isDirty
                        ? t('alterações não salvas · ⌘S salva')
                        : t('markdown · ⌘S salva')}
                </span>
                <div className="flex items-center gap-2">
                    <Button variant="secondary" size="sm" onClick={onCancel}>
                        {t('Cancelar')}
                    </Button>
                    <Button
                        type="submit"
                        disabled={!form.isDirty || form.processing}
                    >
                        {form.processing ? t('Salvando…') : t('Salvar')}
                    </Button>
                </div>
            </div>
        </form>
    );
}
