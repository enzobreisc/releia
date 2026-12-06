import { SlideFigure, SlideLabel } from '@/components/wrapped/wrapped-slide';
import { useTranslation } from '@/hooks/use-translation';
import type { WrappedStreak } from '@/types';

const SINGLE_DAY_STREAK = 1;

export function StreakSlide({ streak }: { streak: WrappedStreak }) {
    const { t, number, shortDate } = useTranslation();
    const dayLabel =
        streak.length === SINGLE_DAY_STREAK
            ? t('dia seguido lendo')
            : t('dias seguidos lendo');

    return (
        <>
            <SlideLabel>{t('Maior sequência')}</SlideLabel>
            <SlideFigure value={number(streak.length)} label={dayLabel} />
            <div className="flex flex-wrap gap-0.5">
                {Array.from({ length: streak.length }, (_, index) => (
                    <span
                        key={index}
                        className="aspect-square max-w-3 min-w-1.5 flex-[1_1_0] rounded-tile bg-heat-4"
                    />
                ))}
            </div>
            {streak.from !== null && streak.to !== null && (
                <p className="text-caption opacity-80">
                    {t('de :from a :to', {
                        from: shortDate(streak.from),
                        to: shortDate(streak.to),
                    })}
                </p>
            )}
        </>
    );
}
