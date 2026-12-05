import type { FormErrors } from '../support/form-errors';
import { optionalInteger, requiredText } from '../support/form-input';
import type { DemoState } from '../state/types';
import type { ReadModel } from './read-model';
import { readIntegerSetting, writeSetting } from './settings';

export const YEARLY_GOAL_KEY = 'yearly_goal';
export const DAILY_GOAL_KEY = 'daily_goal';

const MIN_YEARLY_GOAL = 1;
const MAX_YEARLY_GOAL = 999;
const MIN_DAILY_GOAL = 1;
const MAX_DAILY_GOAL = 2000;

export type GoalInput = { yearly: number | null; daily: number | null };

function inRange(
    value: number | null,
    min: number,
    max: number,
): value is number {
    return value !== null && value >= min && value <= max;
}

/**
 * The goal fields of UpdateGoalRequest (the yearly goal required) and of UpdateProfileRequest
 * (both optional). A blank goal is null; a goal that is set must be in range.
 */
export function readGoalInput(
    body: Record<string, unknown>,
    errors: FormErrors,
    yearlyRequired: boolean,
): GoalInput {
    const yearly = optionalInteger(body.yearly_goal);
    const daily = optionalInteger(body.daily_goal);

    if (yearlyRequired && requiredText(body.yearly_goal) === '') {
        errors.add('yearly_goal', 'O campo meta é obrigatório.');
    } else if (
        yearly !== null &&
        !inRange(yearly, MIN_YEARLY_GOAL, MAX_YEARLY_GOAL)
    ) {
        errors.add('yearly_goal', 'A meta vai de 1 a 999 livros.');
    }

    if (daily !== null && !inRange(daily, MIN_DAILY_GOAL, MAX_DAILY_GOAL)) {
        errors.add('daily_goal', 'A meta diária vai de 1 a 2000 páginas.');
    }

    return { yearly, daily };
}

/** Setting::put for both goals; a null goal clears it. */
export function saveGoals(
    state: DemoState,
    goals: GoalInput,
    day: string,
): void {
    writeSetting(state, YEARLY_GOAL_KEY, goals.yearly, day);
    writeSetting(state, DAILY_GOAL_KEY, goals.daily, day);
}

export function goalsOf(model: ReadModel): GoalInput {
    return {
        yearly: readIntegerSetting(model, YEARLY_GOAL_KEY),
        daily: readIntegerSetting(model, DAILY_GOAL_KEY),
    };
}
