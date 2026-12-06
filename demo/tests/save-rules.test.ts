import { describe, expect, it } from 'vite-plus/test';
import { saveStep } from '@/lib/field-problem';
import { goalProblem } from '@/lib/goal-problem';
import { noteProblem } from '@/lib/note-problem';
import { minutesProblem, pageToProblem } from '@/lib/page-log-problem';

const NO_PROBLEM = null;

describe('saveStep', () => {
    it('explains a problem even when the form is unchanged', () => {
        const problem = { field: 'page_to', key: 'Número de página inválido.' };

        expect(saveStep(problem, true)).toEqual({
            kind: 'explain',
            problem,
        });
    });

    it('skips an unchanged form that has no problem', () => {
        expect(saveStep(NO_PROBLEM, true)).toEqual({ kind: 'skip' });
    });

    it('submits a changed form that has no problem', () => {
        expect(saveStep(NO_PROBLEM, false)).toEqual({ kind: 'submit' });
    });
});

describe('pageToProblem', () => {
    const current = 40;

    it('asks for a page when the input is blank', () => {
        expect(pageToProblem({ input: ' ', currentPage: current })).toEqual({
            field: 'page_to',
            key: 'Informe a página atual.',
        });
    });

    it('rejects a page that is not a whole number', () => {
        expect(pageToProblem({ input: '41.5', currentPage: current })).toEqual({
            field: 'page_to',
            key: 'Número de página inválido.',
        });
    });

    it('rejects a page outside 1 to 20000', () => {
        expect(pageToProblem({ input: '20001', currentPage: current })).toEqual(
            {
                field: 'page_to',
                key: 'Número de página inválido.',
            },
        );
        expect(pageToProblem({ input: '0', currentPage: current })).toEqual({
            field: 'page_to',
            key: 'Número de página inválido.',
        });
    });

    it('rejects a page past the last page of the book', () => {
        expect(
            pageToProblem({ input: '301', currentPage: current, pages: 300 }),
        ).toEqual({
            field: 'page_to',
            key: 'O livro tem :pages páginas.',
            params: { pages: 300 },
        });
    });

    it('asks for a page after the current one, unchanged or behind', () => {
        const expected = {
            field: 'page_to',
            key: 'Informe uma página depois da pág. :page.',
            params: { page: current },
        };

        expect(pageToProblem({ input: '40', currentPage: current })).toEqual(
            expected,
        );
        expect(pageToProblem({ input: '12', currentPage: current })).toEqual(
            expected,
        );
    });

    it('accepts a page after the current one, within the book', () => {
        expect(
            pageToProblem({ input: '41', currentPage: current, pages: 300 }),
        ).toBeNull();
        expect(pageToProblem({ input: '41', currentPage: current })).toBeNull();
    });
});

describe('minutesProblem', () => {
    it('accepts blank minutes, since they are optional', () => {
        expect(minutesProblem('')).toBeNull();
    });

    it('accepts whole minutes from 1 to 1440', () => {
        expect(minutesProblem('1')).toBeNull();
        expect(minutesProblem('1440')).toBeNull();
    });

    it('rejects minutes outside the range or not whole', () => {
        const expected = {
            field: 'minutes',
            key: 'Informe entre 1 e 1440 minutos.',
        };

        expect(minutesProblem('0')).toEqual(expected);
        expect(minutesProblem('1441')).toEqual(expected);
        expect(minutesProblem('2.5')).toEqual(expected);
    });
});

describe('goalProblem', () => {
    it('requires the yearly goal in the goal dialog', () => {
        expect(
            goalProblem({ yearly: '', daily: '', isYearlyRequired: true }),
        ).toEqual({ field: 'yearly_goal', key: 'O campo meta é obrigatório.' });
    });

    it('lets the profile leave the yearly goal blank', () => {
        expect(
            goalProblem({ yearly: '', daily: '', isYearlyRequired: false }),
        ).toBeNull();
    });

    it('keeps the yearly goal between 1 and 999 books', () => {
        const expected = {
            field: 'yearly_goal',
            key: 'A meta vai de 1 a 999 livros.',
        };

        expect(
            goalProblem({ yearly: '0', daily: '', isYearlyRequired: true }),
        ).toEqual(expected);
        expect(
            goalProblem({ yearly: '1000', daily: '', isYearlyRequired: true }),
        ).toEqual(expected);
        expect(
            goalProblem({ yearly: '12', daily: '', isYearlyRequired: true }),
        ).toBeNull();
    });

    it('treats a blank daily goal as no goal, and checks its range otherwise', () => {
        const expected = {
            field: 'daily_goal',
            key: 'A meta diária vai de 1 a 2000 páginas.',
        };

        expect(
            goalProblem({ yearly: '12', daily: '', isYearlyRequired: true }),
        ).toBeNull();
        expect(
            goalProblem({
                yearly: '12',
                daily: '2001',
                isYearlyRequired: true,
            }),
        ).toEqual(expected);
    });

    it('reports the yearly goal first when both are wrong', () => {
        expect(
            goalProblem({ yearly: '0', daily: '0', isYearlyRequired: true }),
        ).toEqual({
            field: 'yearly_goal',
            key: 'A meta vai de 1 a 999 livros.',
        });
    });
});

describe('noteProblem', () => {
    it('requires the note text', () => {
        expect(noteProblem({ body: '  ', page: '' })).toEqual({
            field: 'body_md',
            key: 'Escreva o texto da nota.',
        });
    });

    it('accepts a blank page and rejects a page below 1', () => {
        expect(noteProblem({ body: 'Trecho', page: '' })).toBeNull();
        expect(noteProblem({ body: 'Trecho', page: '0' })).toEqual({
            field: 'page',
            key: 'Número de página inválido.',
        });
    });
});
