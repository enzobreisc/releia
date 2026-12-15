import { router } from '@inertiajs/react';
import { Fragment, useState } from 'react';
import { Button, Chip, Input } from '@/components/form';
import { FinishDialog } from '@/components/reading-dialogs';
import { usePageLogger } from '@/hooks/use-page-logger';
import { useTranslation } from '@/hooks/use-translation';
import {
    MAX_SESSION_MINUTES,
    MIN_SESSION_MINUTES,
    PAGE_BUMPS,
} from '@/lib/session';
import { start as startLiveSession } from '@/routes/live-session';
import type { HomeReading } from '@/types';
import { PageSlider } from './page-slider';

/** The hero shows the full logger; compact rows reuse the same fields without the extras. */
export function ReadingLogger({
    item,
    variant,
    hasLiveSession = false,
    autoFocus = false,
    withMinutes = false,
}: {
    item: HomeReading;
    variant: 'hero' | 'compact';
    hasLiveSession?: boolean;
    autoFocus?: boolean;
    withMinutes?: boolean;
}) {
    const { t, number } = useTranslation();
    const { form, typedPage, save, bump, setPageInput, setMinutes } =
        usePageLogger(item);
    const [finishing, setFinishing] = useState(false);
    const isHero = variant === 'hero';
    const canStartSession = isHero && !hasLiveSession && !item.finish_suggested;
    const pagesAhead = typedPage - item.current_page;

    return (
        <Fragment>
            <form onSubmit={save} noValidate className="flex flex-col gap-3">
                {item.finish_suggested && (
                    <div className="flex flex-wrap items-center gap-3 rounded-sm bg-active px-4 py-3 text-body font-semibold inset-ring inset-ring-primary">
                        <span className="flex-1">
                            {t('Você chegou à última página.')}
                        </span>
                        <Button size="sm" onClick={() => setFinishing(true)}>
                            {t('Terminar e avaliar')}
                        </Button>
                    </div>
                )}

                {isHero && item.pages !== null && (
                    <PageSlider
                        pages={item.pages}
                        savedPage={item.current_page}
                        typedPage={typedPage}
                        label={t('Página atual')}
                        onChange={(page) => setPageInput(String(page))}
                    />
                )}

                {isHero && (
                    <div className="flex justify-between gap-3 text-caption text-muted">
                        <span>
                            {item.pages === null
                                ? t('pág. :page', { page: item.current_page })
                                : t('pág. :page de :pages', {
                                      page: number(item.current_page),
                                      pages: number(item.pages),
                                  })}
                            {item.percent !== null &&
                                ` · ${number(item.percent)}%`}
                        </span>
                        {item.pages !== null && (
                            <span className="max-md:hidden">
                                {t('arraste a barra ou digite')}
                            </span>
                        )}
                    </div>
                )}

                <div className="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center">
                    <div className="flex flex-wrap items-center gap-3 lg:contents">
                        <label className="flex items-center gap-2.5 text-body text-secondary">
                            {t('Estou na pág.')}
                            <Input
                                type="number"
                                min={0}
                                max={item.pages ?? undefined}
                                name="page_to"
                                autoFocus={autoFocus}
                                value={form.data.page_to}
                                onChange={(event) =>
                                    setPageInput(event.target.value)
                                }
                                className="h-10 w-24 font-mono"
                            />
                        </label>
                        {item.pages !== null && (
                            <span className="text-body text-muted">
                                {t('de :pages', { pages: number(item.pages) })}
                            </span>
                        )}
                        {pagesAhead > 0 && (
                            <Chip tone="accent">
                                {t('+:pages pág.', { pages: pagesAhead })}
                            </Chip>
                        )}
                        {withMinutes && (
                            <label className="flex items-center gap-2.5 text-body text-secondary">
                                {t('Minutos (opcional)')}
                                <Input
                                    type="number"
                                    min={MIN_SESSION_MINUTES}
                                    max={MAX_SESSION_MINUTES}
                                    name="minutes"
                                    value={form.data.minutes}
                                    onChange={(event) =>
                                        setMinutes(event.target.value)
                                    }
                                    className="h-10 w-24 font-mono"
                                />
                            </label>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center gap-2 lg:contents">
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
                        <Button
                            variant="text"
                            size="sm"
                            onClick={() => setFinishing(true)}
                        >
                            {t('Terminei')}
                        </Button>
                        {canStartSession && (
                            <Button
                                variant="text"
                                size="sm"
                                onClick={() =>
                                    router.post(
                                        startLiveSession.url(item.book_id),
                                    )
                                }
                            >
                                {t('Iniciar sessão')}
                            </Button>
                        )}
                        <div className="flex items-center gap-3 max-md:w-full md:ml-auto">
                            {isHero && (
                                <span className="text-caption text-muted max-md:hidden">
                                    {t('Enter salva')}
                                </span>
                            )}
                            <Button
                                type="submit"
                                size="sm"
                                disabled={form.processing}
                                className="max-md:flex-1"
                            >
                                {t('Salvar')}
                            </Button>
                        </div>
                    </div>
                </div>

                {(form.errors.page_to ?? form.errors.minutes) && (
                    <p
                        role="alert"
                        className="text-caption font-semibold text-warn"
                    >
                        {form.errors.page_to ?? form.errors.minutes}
                    </p>
                )}
            </form>

            {finishing && (
                <FinishDialog
                    title={item.title}
                    reading={item.history}
                    previous={item.previous}
                    onClose={() => setFinishing(false)}
                />
            )}
        </Fragment>
    );
}
