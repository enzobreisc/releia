import type { Forecast } from '@/types';

export const ALL_PERIOD = 'all';

export type StatsPeriod = {
    selected: string;
    isHistory: boolean;
    isCurrentYear: boolean;
};

/** The backend sends a forecast only for the current year, so its presence marks that year. */
export function describePeriod(
    selected: string,
    forecast: Forecast | null,
): StatsPeriod {
    return {
        selected,
        isHistory: selected === ALL_PERIOD,
        isCurrentYear: forecast !== null,
    };
}
