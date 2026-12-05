import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { bumpPage, PAGE_BUMPS } from '@/lib/session';
import { store } from '@/routes/sessions';
import type { ReadingProgress } from '@/types';

/** Keying by progress makes the form restart from the new value after saving. */
export function SessionForm({
    bookId,
    progress,
    onFinish,
}: {
    bookId: number;
    progress: ReadingProgress;
    onFinish?: () => void;
}) {
    const { t } = useTranslation();
    const form = useForm({
        page_to: String(progress.current_page),
        minutes: '',
    });

    function save(event: FormEvent) {
        event.preventDefault();
        form.submit(store(bookId), {
            preserveScroll: true,
            onSuccess: () => form.reset('minutes'),
        });
    }

    function bump(pages: number) {
        form.setData(
            'page_to',
            String(
                bumpPage(
                    Number(form.data.page_to) || progress.current_page,
                    pages,
                    progress.pages,
                ),
            ),
        );
    }

    return (
        <form
            key={progress.current_page}
            onSubmit={save}
            className="flex flex-wrap items-end gap-3"
        >
            <Field label={t('Parei na página')}>
                <Input
                    type="number"
                    min={1}
                    max={progress.pages ?? undefined}
                    value={form.data.page_to}
                    onChange={(event) =>
                        form.setData('page_to', event.target.value)
                    }
                    className="w-37.5"
                />
            </Field>
            <div className="flex gap-1.5">
                {PAGE_BUMPS.map((pages) => (
                    <Button
                        key={pages}
                        variant="secondary"
                        size="sm"
                        onClick={() => bump(pages)}
                    >
                        +{pages}
                    </Button>
                ))}
            </div>
            <Field label={t('Minutos')}>
                <Input
                    type="number"
                    min={1}
                    placeholder={t('opcional')}
                    value={form.data.minutes}
                    onChange={(event) =>
                        form.setData('minutes', event.target.value)
                    }
                    className="w-37.5"
                />
            </Field>
            <Button
                type="submit"
                variant="secondary"
                disabled={form.processing}
            >
                {form.processing ? t('Salvando…') : t('Registrar')}
                <span className="text-label font-normal text-muted">↵</span>
            </Button>
            {onFinish && (
                <Button variant="secondary" onClick={onFinish}>
                    {t('Terminei')}
                </Button>
            )}
            {(form.errors.page_to || form.errors.minutes) && (
                <p
                    role="alert"
                    className="basis-full text-caption font-semibold text-warn"
                >
                    {form.errors.page_to ?? form.errors.minutes}
                </p>
            )}
        </form>
    );
}
