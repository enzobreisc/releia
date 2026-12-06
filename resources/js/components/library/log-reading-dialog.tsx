import { useState } from 'react';
import { BookCover } from '@/components/book-cover';
import { Dialog, DialogCancelButton } from '@/components/dialog';
import { Button, Chip, Field, Input } from '@/components/form';
import { FinishDialog } from '@/components/reading-dialogs';
import { usePageLogger } from '@/hooks/use-page-logger';
import { useTranslation } from '@/hooks/use-translation';
import {
    MAX_SESSION_MINUTES,
    MIN_SESSION_MINUTES,
    PAGE_BUMPS,
} from '@/lib/session';
import type { HomeReading } from '@/types';

const FORM_ID = 'log-reading-form';

/** Finishing swaps this dialog for the finish dialog, so only one is open at a time. */
export function LogReadingDialog({
    reading,
    onClose,
}: {
    reading: HomeReading;
    onClose: () => void;
}) {
    const [finishing, setFinishing] = useState(false);

    if (finishing) {
        return (
            <FinishDialog
                title={reading.title}
                reading={reading.history}
                previous={reading.previous}
                onClose={onClose}
            />
        );
    }

    return (
        <LogReadingForm
            reading={reading}
            onClose={onClose}
            onFinish={() => setFinishing(true)}
        />
    );
}

function LogReadingForm({
    reading,
    onClose,
    onFinish,
}: {
    reading: HomeReading;
    onClose: () => void;
    onFinish: () => void;
}) {
    const { t, number, shortDate } = useTranslation();
    const { form, typedPage, save, bump, setPageInput, setMinutes } =
        usePageLogger(reading, onClose);
    const pagesAhead = typedPage - reading.current_page;
    const lastSessionOn = reading.history.last_session_on;

    return (
        <Dialog
            title={t('Registrar leitura')}
            onClose={onClose}
            isDirty={form.isDirty}
            footer={
                <>
                    <span className="mr-auto self-center text-caption text-muted">
                        {t('Enter salva')}
                    </span>
                    <DialogCancelButton />
                    <Button
                        type="submit"
                        form={FORM_ID}
                        disabled={form.processing}
                    >
                        {t('Salvar')}
                    </Button>
                </>
            }
        >
            <div className="flex items-center gap-3.5">
                <BookCover
                    src={reading.cover_url}
                    title={reading.title}
                    author={reading.authors}
                    className="w-12"
                />
                <div className="flex min-w-0 flex-col gap-0.5">
                    <p className="truncate text-body font-semibold text-text">
                        {reading.title}
                    </p>
                    <p className="truncate text-caption text-muted">
                        {[
                            reading.authors,
                            lastSessionOn &&
                                t('última sessão em :date', {
                                    date: shortDate(lastSessionOn),
                                }),
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>
                </div>
            </div>

            <form
                id={FORM_ID}
                onSubmit={save}
                noValidate
                className="flex flex-col gap-4"
            >
                <div className="flex flex-wrap items-center gap-3">
                    <label className="flex items-center gap-3 font-display text-title font-semibold text-text">
                        {t('Estou na pág.')}
                        <Input
                            type="number"
                            min={0}
                            max={reading.pages ?? undefined}
                            name="page_to"
                            autoFocus
                            value={form.data.page_to}
                            onChange={(event) =>
                                setPageInput(event.target.value)
                            }
                            className="h-12 w-28 font-mono text-heading"
                        />
                    </label>
                    {reading.pages !== null && (
                        <span className="font-display text-title text-muted">
                            {t('de :pages', { pages: number(reading.pages) })}
                        </span>
                    )}
                    {pagesAhead > 0 && (
                        <Chip tone="accent">
                            {t('+:pages pág.', { pages: pagesAhead })}
                        </Chip>
                    )}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    {PAGE_BUMPS.map((pages) => (
                        <Button
                            key={pages}
                            variant="secondary"
                            size="sm"
                            onClick={() => bump(pages)}
                        >
                            +{number(pages)}
                        </Button>
                    ))}
                    <Button variant="secondary" size="sm" onClick={onFinish}>
                        {t('Terminei')}
                    </Button>
                </div>

                <Field label={t('Minutos (opcional)')} className="w-40">
                    <Input
                        type="number"
                        min={MIN_SESSION_MINUTES}
                        max={MAX_SESSION_MINUTES}
                        inputMode="numeric"
                        name="minutes"
                        value={form.data.minutes}
                        onChange={(event) => setMinutes(event.target.value)}
                        className="font-mono"
                    />
                </Field>

                {(form.errors.page_to ?? form.errors.minutes) && (
                    <p
                        role="alert"
                        className="text-caption font-semibold text-warn"
                    >
                        {form.errors.page_to ?? form.errors.minutes}
                    </p>
                )}
            </form>
        </Dialog>
    );
}
