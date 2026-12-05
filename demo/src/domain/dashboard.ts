import type { ReadingRow } from '../state/types';
import { dayOf, daysInYear, dayOfYear, yearOf } from '../support/day';
import { phpRound } from '../support/php-round';
import type { ReadModel } from './read-model';
import { sessionsOf } from './readings';
import { readIntegerSetting } from './settings';

const DAILY_GOAL_SETTING = 'daily_goal';
const YEARLY_GOAL_SETTING = 'yearly_goal';

export type YearGoalValues = {
    year: number;
    goal: number | null;
    finished: number;
    projected: number;
};

function latestSessionId(model: ReadModel, readingId: number): number | null {
    const ids = sessionsOf(model, readingId).map((session) => session.id);

    return ids.length === 0 ? null : Math.max(...ids);
}

function currentReadings(
    model: ReadModel,
    status: ReadingRow['status'],
): ReadingRow[] {
    return [...model.currentReadingByBook.values()].filter(
        (reading) => reading.status === status,
    );
}

/**
 * DashboardService::readingsInProgress: current readings being read, ordered by the
 * latest logged session; a reading with no session goes last, then the newest id.
 */
export function readingsInProgress(model: ReadModel): ReadingRow[] {
    return currentReadings(model, 'reading')
        .map((reading) => ({
            reading,
            session: latestSessionId(model, reading.id),
        }))
        .sort(
            (left, right) =>
                Number(left.session === null) -
                    Number(right.session === null) ||
                (right.session ?? 0) - (left.session ?? 0) ||
                right.reading.id - left.reading.id,
        )
        .map(({ reading }) => reading);
}

/** Rereads count too: every reading finished in the year is a finished book. */
export function yearGoal(model: ReadModel): YearGoalValues {
    const year = yearOf(model.today);
    const finished = model.state.tables.readings.filter(
        (reading) =>
            reading.status === 'read' &&
            reading.finished_at !== null &&
            yearOf(dayOf(reading.finished_at)) === year,
    ).length;
    const daysPassed = dayOfYear(model.today);

    return {
        year,
        goal: readIntegerSetting(model, YEARLY_GOAL_SETTING),
        finished,
        projected: phpRound((finished / daysPassed) * daysInYear(year)),
    };
}

export function dailyGoal(model: ReadModel): number | null {
    return readIntegerSetting(model, DAILY_GOAL_SETTING);
}
