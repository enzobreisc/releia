import { SectionTitle } from '@/components/page-header';
import { StarRating } from '@/components/star-rating';
import { useTranslation } from '@/hooks/use-translation';
import type { ReadingHistory } from '@/types';
import { PanelStat, PeriodStat, panelClass } from './panel-stat';

export function ReadPanel({
    reading,
    pages,
    onRate,
    onEditDates,
}: {
    reading: ReadingHistory;
    pages: number | null;
    onRate: (rating: number | null) => void;
    onEditDates: () => void;
}) {
    const { t, plural, number } = useTranslation();
    const paceLabel = reading.pages_per_day
        ? t(':pages págs/dia', { pages: Math.round(reading.pages_per_day) })
        : '—';
    const details = [
        plural(reading.sessions_count, 'sessão', 'sessões'),
        pages && t(':pages págs', { pages: number(pages) }),
    ].filter(Boolean);

    return (
        <section className={panelClass()}>
            <SectionTitle>{t('Sua avaliação')}</SectionTitle>
            <div className="flex flex-col gap-3">
                <StarRating value={reading.rating} onChange={onRate} />
                {reading.rating === null && (
                    <p className="text-caption font-semibold text-warn">
                        {t('sem nota ainda: dê estrelas acima')}
                    </p>
                )}
            </div>
            <dl className="grid grid-cols-[repeat(auto-fit,minmax(min(150px,100%),1fr))] gap-4">
                <PanelStat label={t('Tempo')}>
                    {reading.days ? plural(reading.days, 'dia', 'dias') : '—'}
                </PanelStat>
                <PeriodStat reading={reading} onEditDates={onEditDates} />
                <PanelStat label={t('Ritmo')}>{paceLabel}</PanelStat>
            </dl>
            <p className="text-caption font-medium text-muted">
                {details.join(' · ')}
            </p>
        </section>
    );
}
