import { useTodayComparison } from '@/hooks/use-today-comparison';
import { useTranslation } from '@/hooks/use-translation';
import { today } from '@/lib/dates';
import type { HomeReading, HomeToday, YearGoal } from '@/types';
import { GoalTile } from './goal-tile';
import { PaceTile } from './pace-tile';

export function PaceRow({
    reading,
    day,
    goal,
}: {
    reading: HomeReading | undefined;
    day: HomeToday;
    goal: YearGoal;
}) {
    const { t, number, shortDate } = useTranslation();
    const todayCaption = useTodayComparison({
        pagesToday: day.pages,
        averagePages: day.average,
        dailyGoal: day.goal,
    });
    const pace = reading?.pace ?? day.average;
    const daysLeft = reading?.days_left ?? null;

    return (
        <div className="grid grid-cols-1 gap-x-10 gap-y-6 sm:grid-cols-3">
            <GoalTile goal={goal} dailyGoal={day.goal} />
            <PaceTile
                label={t('Hoje')}
                value={t(':pages pág.', { pages: number(day.pages) })}
                caption={todayCaption}
            />
            <PaceTile
                label={t('Ritmo')}
                value={
                    pace === null
                        ? '—'
                        : t(':pages pág./dia', { pages: Math.round(pace) })
                }
                caption={
                    daysLeft === null
                        ? null
                        : t('termina em :date', {
                              date: shortDate(today(daysLeft)),
                          })
                }
            />
        </div>
    );
}
