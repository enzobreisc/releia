import { translateText } from '@/lib/i18n';
import { bookOf } from '../domain/books';
import { readGoalInput, saveGoals } from '../domain/goals';
import { MAX_PINS, PINS_SETTING } from '../domain/profile-reads';
import {
    canPin,
    pinBook,
    readLocaleInput,
    readReaderInput,
    saveReader,
    unpinBook,
} from '../domain/profile-writes';
import { createReadModel } from '../domain/read-model';
import {
    captureUndo,
    forgetUndo,
    rememberUndo,
    undoScope,
} from '../domain/undo';
import { profileProps } from '../presenters/profile';
import {
    json,
    redirectBack,
    render,
    route,
    successToast,
    type RouteContext,
    type RouteResult,
} from '../server/router';
import { FormErrors } from '../support/form-errors';
import { formRefusable } from './flash';
import { integerOrNull } from './route-input';

const NOT_FOUND_TEXT = 'Página não encontrada';

route('GET', '/profile', ({ state, today }) => {
    const model = createReadModel(state, today, new Date());

    return render('profile', profileProps(model));
});

route('PUT', '/profile', ({ state, body, today }) =>
    formRefusable(() => {
        const errors = new FormErrors(state.runtime.locale);
        const input = readReaderInput(body, errors);
        const goals = readGoalInput(body, errors, false);
        const locale = readLocaleInput(body, errors, state.runtime.locale);

        errors.throwIfAny();

        forgetUndo();
        saveReader(createReadModel(state, today, new Date()), input);
        saveGoals(state, goals, today);
        state.runtime.locale = locale;

        return redirectBack({
            toast: successToast(translateText(locale, 'Perfil salvo')),
        });
    }),
);

function pinAction(ctx: RouteContext): RouteResult {
    const { state, body, today, locale } = ctx;
    const model = createReadModel(state, today, new Date());
    const bookId = integerOrNull(body.book_id);

    if (bookId === null || !model.bookById.has(bookId)) {
        return redirectBack();
    }

    if (!canPin(model, bookId)) {
        const errors = new FormErrors(state.runtime.locale);

        errors.add('book_id', 'Você pode fixar até :max livros.', {
            max: MAX_PINS,
        });
        errors.throwIfAny();
    }

    forgetUndo();
    pinBook(model, bookId);

    return redirectBack({
        toast: successToast(
            translateText(locale, 'Fixado no perfil'),
            bookOf(model, bookId).title,
        ),
    });
}

route('POST', '/profile/pins', (ctx) => formRefusable(() => pinAction(ctx)));

route('DELETE', '/profile/pins/{book}', ({ state, params, today, locale }) => {
    const model = createReadModel(state, today, new Date());
    const bookId = integerOrNull(params.book);

    if (bookId === null || !model.bookById.has(bookId)) {
        return json({ message: translateText(locale, NOT_FOUND_TEXT) }, 404);
    }

    const snapshot = captureUndo(state, [
        undoScope('settings', { key: PINS_SETTING }, null),
    ]);
    const title = bookOf(model, bookId).title;

    unpinBook(model, bookId);

    return redirectBack({
        toast: {
            ...successToast(translateText(locale, 'Desafixado'), title),
            undo: rememberUndo(snapshot),
        },
    });
});
