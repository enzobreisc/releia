import { useTranslation } from '@/hooks/use-translation';

type TodayComparisonInput = {
    pagesToday: number;
    averagePages: number | null;
    /** When set, the goal replaces the average as the mark to reach. */
    dailyGoal: number | null;
};

/** Caption comparing today with the goal, or with the average when there is no goal. */
export function useTodayComparison({
    pagesToday,
    averagePages,
    dailyGoal,
}: TodayComparisonInput): string | null {
    const { t } = useTranslation();

    function averageComparison(average: number) {
        const difference = pagesToday - Math.round(average);

        if (difference === 0) {
            return t('na média');
        }

        return difference > 0
            ? t(':pages acima da média', { pages: difference })
            : t(':pages abaixo da média', { pages: -difference });
    }

    function goalComparison(goal: number) {
        if (pagesToday < goal) {
            return t('faltam :pages págs para a meta', {
                pages: goal - pagesToday,
            });
        }

        return pagesToday === goal
            ? t('meta batida')
            : t('meta batida, :pages acima', { pages: pagesToday - goal });
    }

    if (dailyGoal !== null) {
        return goalComparison(dailyGoal);
    }

    return averagePages === null ? null : averageComparison(averagePages);
}
