import { translateText } from '@/lib/i18n';
import { readGoalInput, saveGoals } from '../domain/goals';
import { createReadModel } from '../domain/read-model';
import { forgetUndo } from '../domain/undo';
import { readLocaleInput } from '../domain/settings-writes';
import { settingsProps } from '../presenters/settings';
import { redirectBack, render, route, successToast } from '../server/router';
import { FormErrors } from '../support/form-errors';
import { formRefusable } from './flash';

route('GET', '/settings', ({ state, today }) =>
    render(
        'settings',
        settingsProps(createReadModel(state, today, new Date())),
    ),
);

route('PUT', '/settings', ({ state, body, today }) =>
    formRefusable(() => {
        const errors = new FormErrors(state.runtime.locale);
        const goals = readGoalInput(body, errors, false);
        const locale = readLocaleInput(body, errors, state.runtime.locale);

        errors.throwIfAny();

        forgetUndo();
        saveGoals(state, goals, today);
        state.runtime.locale = locale;

        return redirectBack({
            toast: successToast(translateText(locale, 'Ajustes salvos')),
        });
    }),
);
