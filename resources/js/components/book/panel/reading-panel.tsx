import { ReadingLogger } from '@/components/reading/reading-logger';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { today } from '@/lib/dates';
import type {
    BookDetail,
    HomeReading,
    ReadingHistory,
    ReadingProgress,
} from '@/types';
import { panelClass } from './panel-stat';

export function ReadingPanel({
    book,
    progress,
    reading,
    previous,
    onEditDates,
}: {
    book: BookDetail;
    progress: ReadingProgress;
    reading: ReadingHistory;
    previous: ReadingHistory | null;
    onEditDates: () => void;
}) {
    const { t, plural, shortDate, ordinal, number } = useTranslation();
    const finishesOn =
        progress.days_left === null
            ? null
            : shortDate(today(progress.days_left));
    const started = reading.started_at ? shortDate(reading.started_at) : '—';

    return (
        <section id="log" aria-label={t('Progresso')} className={panelClass()}>
            <div className="flex items-baseline justify-between gap-3">
                <SectionTitle>
                    {t('Progresso da :ordinal leitura', {
                        ordinal: ordinal(reading.number, 'feminine'),
                    })}
                </SectionTitle>
                {progress.percent !== null && (
                    <span className="font-mono text-caption text-link">
                        {number(progress.percent)}%
                    </span>
                )}
            </div>

            <ReadingLogger
                key={progress.current_page}
                item={toHomeReading(book, progress, reading, previous)}
                variant="hero"
                withMinutes
            />

            <p className="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-border pt-5 text-caption font-medium text-muted">
                {progress.pace !== null && (
                    <span>
                        {t(':pages págs/dia', {
                            pages: number(Math.round(progress.pace)),
                        })}
                    </span>
                )}
                {finishesOn && (
                    <span>{t('termina ~:date', { date: finishesOn })}</span>
                )}
                <span>
                    {plural(reading.sessions_count, 'sessão', 'sessões')}
                </span>
                <span className="flex items-baseline gap-2">
                    {t('começou :date', { date: started })}
                    <button
                        type="button"
                        onClick={onEditDates}
                        aria-label={t('Editar data de início')}
                        className="font-bold text-link hover:underline"
                    >
                        {t('editar')}
                    </button>
                </span>
            </p>
        </section>
    );
}

function toHomeReading(
    book: BookDetail,
    progress: ReadingProgress,
    reading: ReadingHistory,
    previous: ReadingHistory | null,
): HomeReading {
    return {
        ...progress,
        reading_id: reading.id,
        book_id: book.id,
        title: book.title,
        authors: book.authors,
        cover_url: book.cover_url,
        history: reading,
        previous,
    };
}
