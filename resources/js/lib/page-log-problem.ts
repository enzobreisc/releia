import { MAX_SESSION_MINUTES, MIN_SESSION_MINUTES } from '@/lib/session';
import { isIntegerWithin, type FieldProblem } from '@/lib/field-problem';

const PAGE_FIELD = 'page_to';
const MINUTES_FIELD = 'minutes';
const PAGE_MIN = 1;
const PAGE_MAX = 20000;

/** Same order and wording as the server: empty, invalid, past the book, not after the current page. */
export function pageToProblem({
    input,
    currentPage,
    pages = null,
}: {
    input: string;
    currentPage: number;
    pages?: number | null;
}): FieldProblem<'page_to'> | null {
    if (input.trim() === '') {
        return { field: PAGE_FIELD, key: 'Informe a página atual.' };
    }

    const page = Number(input);

    if (!isIntegerWithin(input, PAGE_MIN, PAGE_MAX)) {
        return { field: PAGE_FIELD, key: 'Número de página inválido.' };
    }

    if (pages !== null && page > pages) {
        return {
            field: PAGE_FIELD,
            key: 'O livro tem :pages páginas.',
            params: { pages },
        };
    }

    if (page <= currentPage) {
        return {
            field: PAGE_FIELD,
            key: 'Informe uma página depois da pág. :page.',
            params: { page: currentPage },
        };
    }

    return null;
}

/** Minutes are optional: blank is fine, anything typed must be in range. */
export function minutesProblem(input: string): FieldProblem<'minutes'> | null {
    if (input.trim() === '') {
        return null;
    }

    return isIntegerWithin(input, MIN_SESSION_MINUTES, MAX_SESSION_MINUTES)
        ? null
        : { field: MINUTES_FIELD, key: 'Informe entre 1 e 1440 minutos.' };
}
