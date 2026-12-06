import { STATUS_DOT } from '@/components/book/constants';
import { StarRating } from '@/components/star-rating';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { BookDetail, ReadingHistory } from '@/types';
import { PanelStat, PeriodStat, panelClass } from './panel-stat';

export function AbandonedPanel({
    book,
    reading,
    onRate,
    onEditDates,
}: {
    book: BookDetail;
    reading: ReadingHistory;
    onRate: (rating: number | null) => void;
    onEditDates: () => void;
}) {
    const { t, number } = useTranslation();
    const title = book.pages
        ? t('Abandonado na p. :page de :pages', {
              page: number(reading.current_page),
              pages: number(book.pages),
          })
        : t('Abandonado na p. :page', { page: number(reading.current_page) });

    return (
        <section className={panelClass('inset-ring-warn-line')}>
            <div className="flex flex-col gap-2">
                <div className="flex items-center gap-2.5">
                    <span
                        aria-hidden="true"
                        className={cn(
                            'size-1.5 rounded-full',
                            STATUS_DOT.abandoned,
                        )}
                    />
                    <span className="text-body font-extrabold">{title}</span>
                </div>
                <p className="text-caption font-semibold text-muted">
                    {t('motivo: :reason', {
                        reason: reading.abandon_reason ?? t('não informado'),
                    })}
                </p>
            </div>
            <dl className="grid grid-cols-[repeat(auto-fit,minmax(min(150px,100%),1fr))] gap-4">
                <PeriodStat reading={reading} onEditDates={onEditDates} />
                <PanelStat label={t('Sessões')}>
                    {number(reading.sessions_count)}
                </PanelStat>
                <PanelStat label={t('Nota')}>
                    <StarRating value={reading.rating} onChange={onRate} />
                </PanelStat>
            </dl>
        </section>
    );
}
