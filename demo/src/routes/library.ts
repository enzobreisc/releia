import { translateText } from '@/lib/i18n';
import {
    addShelf,
    placeBookOn,
    removeShelf,
    renameShelf,
    setLyingDown,
} from '../domain/bookcase-commands';
import { findBookshelf } from '../domain/bookcase';
import {
    type MoveInput,
    parseLyingDown,
    parseMoveInput,
    parseShelfName,
    toInteger,
} from '../domain/bookcase-input';
import { parseLibraryFilter } from '../domain/library';
import { createReadModel, type ReadModel } from '../domain/read-model';
import { moveBookInLine } from '../domain/shelf-order';
import { libraryProps } from '../presenters/library';
import type { BookRow, BookshelfRow } from '../state/types';
import {
    json,
    redirectBack,
    render,
    route,
    successToast,
    type RouteContext,
    type RouteResult,
} from '../server/router';

const LIBRARY_PATH = '/library';
const NOT_FOUND_STATUS = 404;
const NOT_FOUND_MESSAGE = 'Página não encontrada';

function modelOf(context: RouteContext): ReadModel {
    return createReadModel(context.state, context.today, new Date());
}

function notFound(context: RouteContext): RouteResult {
    return json(
        { message: translateText(context.locale, NOT_FOUND_MESSAGE) },
        NOT_FOUND_STATUS,
    );
}

function bookshelfParam(context: RouteContext): BookshelfRow | undefined {
    const id = toInteger(context.params.bookshelf);

    return id === null ? undefined : findBookshelf(context.state.tables, id);
}

function bookParam(
    context: RouteContext,
    model: ReadModel,
): BookRow | undefined {
    const id = toInteger(context.params.book);

    return id === null ? undefined : model.bookById.get(id);
}

function libraryIndex(context: RouteContext): RouteResult {
    return render(
        'library',
        libraryProps(modelOf(context), parseLibraryFilter(context.query)),
    );
}

function storeShelf(context: RouteContext): RouteResult {
    const name = parseShelfName(context.body);

    if (name === null) {
        return redirectBack();
    }

    addShelf(context.state.tables, name, new Date());

    return redirectBack();
}

function updateShelf(context: RouteContext): RouteResult {
    const shelf = bookshelfParam(context);

    if (shelf === undefined) {
        return notFound(context);
    }

    const name = parseShelfName(context.body);

    if (name === null) {
        return redirectBack();
    }

    renameShelf(shelf, name, new Date());

    return redirectBack();
}

function deleteShelf(context: RouteContext): RouteResult {
    const shelf = bookshelfParam(context);

    if (shelf === undefined) {
        return notFound(context);
    }

    removeShelf(context.state.tables, shelf);

    return redirectBack({
        toast: successToast(
            translateText(context.locale, 'Prateleira apagada'),
            shelf.name,
        ),
    });
}

/** The book a move drops before, and the shelf it lands on, must both exist. */
function isKnownMoveTarget(model: ReadModel, input: MoveInput): boolean {
    const { beforeBookId, bookshelfId } = input;
    const bookExists =
        beforeBookId === null || model.bookById.has(beforeBookId);
    const shelfExists =
        bookshelfId === null ||
        findBookshelf(model.state.tables, bookshelfId) !== undefined;

    return bookExists && shelfExists;
}

function moveBookHandler(context: RouteContext): RouteResult {
    const model = modelOf(context);
    const book = bookParam(context, model);

    if (book === undefined) {
        return notFound(context);
    }

    const input = parseMoveInput(context.body);

    if (input === null || !isKnownMoveTarget(model, input)) {
        return redirectBack();
    }

    moveBookInLine(model, book.id, input.beforeBookId);
    placeBookOn(book, input.bookshelfId);

    return redirectBack();
}

function updatePostureHandler(context: RouteContext): RouteResult {
    const book = bookParam(context, modelOf(context));

    if (book === undefined) {
        return notFound(context);
    }

    const isLyingDown = parseLyingDown(context.body);

    if (isLyingDown === null) {
        return redirectBack();
    }

    setLyingDown(book, isLyingDown);

    return redirectBack();
}

route('GET', LIBRARY_PATH, libraryIndex);
route('POST', '/bookshelves', storeShelf);
route('PATCH', '/bookshelves/{bookshelf}', updateShelf);
route('DELETE', '/bookshelves/{bookshelf}', deleteShelf);
route('PATCH', '/library/{book}/position', moveBookHandler);
route('PATCH', '/library/{book}/posture', updatePostureHandler);
