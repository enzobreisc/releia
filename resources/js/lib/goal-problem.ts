import { isIntegerWithin, type FieldProblem } from '@/lib/field-problem';
import {
    DAILY_GOAL_MAX,
    DAILY_GOAL_MIN,
    YEARLY_GOAL_MAX,
    YEARLY_GOAL_MIN,
} from '@/lib/input-limits';

/** Mirrors the server's ValidatesGoals: the yearly goal is required only in the goal dialog. */
export function goalProblem({
    yearly,
    daily,
    isYearlyRequired,
}: {
    yearly: string;
    daily: string;
    isYearlyRequired: boolean;
}): FieldProblem<'yearly_goal' | 'daily_goal'> | null {
    return yearlyProblem(yearly, isYearlyRequired) ?? dailyProblem(daily);
}

function yearlyProblem(
    input: string,
    isRequired: boolean,
): FieldProblem<'yearly_goal'> | null {
    if (input.trim() === '') {
        return isRequired
            ? { field: 'yearly_goal', key: 'O campo meta é obrigatório.' }
            : null;
    }

    return isIntegerWithin(input, YEARLY_GOAL_MIN, YEARLY_GOAL_MAX)
        ? null
        : { field: 'yearly_goal', key: 'A meta vai de 1 a 999 livros.' };
}

function dailyProblem(input: string): FieldProblem<'daily_goal'> | null {
    if (input.trim() === '') {
        return null;
    }

    return isIntegerWithin(input, DAILY_GOAL_MIN, DAILY_GOAL_MAX)
        ? null
        : {
              field: 'daily_goal',
              key: 'A meta diária vai de 1 a 2000 páginas.',
          };
}
