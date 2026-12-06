import { isIntegerWithin, type FieldProblem } from '@/lib/field-problem';

const NOTE_PAGE_MIN = 1;
const NOTE_PAGE_MAX = 100000;

export function noteProblem({
    body,
    page,
}: {
    body: string;
    page: string;
}): FieldProblem<'body_md' | 'page'> | null {
    if (body.trim() === '') {
        return { field: 'body_md', key: 'Escreva o texto da nota.' };
    }

    const isPageValid =
        page.trim() === '' ||
        isIntegerWithin(page, NOTE_PAGE_MIN, NOTE_PAGE_MAX);

    return isPageValid
        ? null
        : { field: 'page', key: 'Número de página inválido.' };
}
