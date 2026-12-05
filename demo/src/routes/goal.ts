import { readGoalInput, saveGoals } from '../domain/goals';
import { yearOf } from '../support/day';
import { FormErrors } from '../support/form-errors';
import {
    route,
    redirectBack,
    type RouteContext,
    type RouteResult,
} from '../server/router';
import { formRefusable, successNotice, translateFor } from './flash';

/** UpdateGoalRequest: the yearly goal is required; the daily one is optional and checked when given. */
function validGoals(ctx: RouteContext): {
    yearly: number;
    daily: number | null;
} {
    const { state, body } = ctx;
    const errors = new FormErrors(state.runtime.locale);
    const goals = readGoalInput(body, errors, true);

    errors.throwIfAny();

    return { yearly: goals.yearly ?? 0, daily: goals.daily };
}

function updateAction(ctx: RouteContext): RouteResult {
    const { state, today } = ctx;
    const { yearly, daily } = validGoals(ctx);

    saveGoals(state, { yearly, daily }, today);

    return redirectBack({
        toast: successNotice(
            translateFor(state, 'Meta salva'),
            translateFor(state, ':count livros em :year', {
                count: yearly,
                year: yearOf(today),
            }),
        ),
    });
}

route('PUT', '/goal', (ctx) => formRefusable(() => updateAction(ctx)));
