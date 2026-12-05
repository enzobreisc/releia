import { useTranslation } from '@/hooks/use-translation';
import type { StatsPeriod } from '@/lib/stats';
import type { Forecast, Indicators } from '@/types';

export function useBooksSentence(
    indicators: Indicators,
    forecast: Forecast | null,
    period: StatsPeriod,
): string {
    const { t, number } = useTranslation();
    const books =
        indicators.books_read === 1 ? t('livro lido') : t('livros lidos');

    if (period.isHistory) {
        return t(':books no histórico.', { books });
    }

    const readSentence = t(':books em :year.', {
        books,
        year: period.selected,
    });
    if (forecast === null) {
        return readSentence;
    }

    const projection = number(forecast.projection);
    const pace = t('No ritmo atual você termina o ano com :projection.', {
        projection,
    });
    if (forecast.goal === null) {
        return `${readSentence} ${pace}`;
    }

    const goal = number(forecast.goal);
    const goalStatus =
        forecast.projection >= forecast.goal
            ? t('Cumprindo a meta de :goal.', { goal })
            : t('Abaixo da meta de :goal.', { goal });

    return `${readSentence} ${pace} ${goalStatus}`;
}
