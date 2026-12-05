import { router } from '@inertiajs/react';
import { NumbersSlide } from '@/components/wrapped/numbers-slide';
import { StreakSlide } from '@/components/wrapped/streak-slide';
import { SummarySlide } from '@/components/wrapped/summary-slide';
import { TopSlide } from '@/components/wrapped/top-slide';
import { Button, Chip, Segmented } from '@/components/form';
import { PageHeader } from '@/components/page-header';
import { WrappedSlide } from '@/components/wrapped/wrapped-slide';
import { useTranslation } from '@/hooks/use-translation';
import { useWrappedExport } from '@/hooks/use-wrapped-export';
import { show as wrappedShow } from '@/routes/wrapped';
import type { NamedCount, ReadingRef, WrappedStreak } from '@/types';

type WrappedProps = {
    year: number;
    years: number[];
    summary: {
        books_read: number;
        pages_read: number;
        pages_per_day: number | null;
    };
    genre: NamedCount | null;
    fastest: ReadingRef | null;
    longest: ReadingRef | null;
    best_month: NamedCount | null;
    streak: WrappedStreak;
    top: ReadingRef[];
    /** Titles reread and finished in the year. */
    rereads: string[];
};

export default function Wrapped({
    year,
    years,
    summary,
    genre,
    fastest,
    longest,
    best_month,
    streak,
    top,
    rereads,
}: WrappedProps) {
    const { t } = useTranslation();
    const { registerSlide, exporting, exportError, downloadSlides } =
        useWrappedExport(year);

    return (
        <>
            <PageHeader
                label={t('Seu histórico')}
                title={t('Wrapped :year', { year })}
                actions={
                    <div className="flex flex-wrap items-center gap-2.5">
                        {years.length > 1 ? (
                            <Segmented
                                options={years.map((option) => ({
                                    value: String(option),
                                    label: String(option),
                                }))}
                                value={String(year)}
                                onChange={(option) =>
                                    router.get(
                                        wrappedShow.url(),
                                        { year: option },
                                        { preserveScroll: true, replace: true },
                                    )
                                }
                            />
                        ) : (
                            <Chip>{String(year)}</Chip>
                        )}
                        <Button onClick={downloadSlides} disabled={exporting}>
                            {exporting
                                ? t('Gerando imagens…')
                                : t('Exportar 4 imagens')}
                        </Button>
                    </div>
                }
            />

            {exportError && (
                <p role="alert" className="text-body text-danger">
                    {exportError}
                </p>
            )}

            <div className="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4">
                <WrappedSlide
                    position={1}
                    tone="heat-2"
                    registerRef={registerSlide(0)}
                >
                    <SummarySlide
                        year={year}
                        booksRead={summary.books_read}
                        pagesRead={summary.pages_read}
                        pagesPerDay={summary.pages_per_day}
                    />
                </WrappedSlide>
                <WrappedSlide
                    position={2}
                    tone="heat-4"
                    registerRef={registerSlide(1)}
                >
                    <TopSlide readings={top} />
                </WrappedSlide>
                <WrappedSlide
                    position={3}
                    tone="heat-1"
                    registerRef={registerSlide(2)}
                >
                    <StreakSlide streak={streak} />
                </WrappedSlide>
                <WrappedSlide
                    position={4}
                    tone="surface"
                    registerRef={registerSlide(3)}
                >
                    <NumbersSlide
                        genre={genre}
                        fastest={fastest}
                        longest={longest}
                        bestMonth={best_month}
                        rereads={rereads}
                    />
                </WrappedSlide>
            </div>

            <p className="text-caption text-muted">
                {t(
                    'Cada slide sai como imagem vertical, pronta para compartilhar.',
                )}
            </p>
        </>
    );
}
