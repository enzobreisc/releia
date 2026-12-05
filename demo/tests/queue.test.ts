import { describe, expect, it } from 'vite-plus/test';
import {
    MAX_CANDIDATE_MATCHES,
    matchCandidates,
    moveItem,
    positionLabel,
    totalPagesOf,
} from '@/lib/queue';
import type { QueueCandidate, QueueEntry } from '@/types/queue';

function candidate(id: number, title: string, authors = ''): QueueCandidate {
    return { id, title, authors, cover_url: null, is_reread: false };
}

describe('matchCandidates', () => {
    const candidates = [
        candidate(1, 'Torto Arado', 'Itamar Vieira Junior'),
        candidate(2, 'Memórias Póstumas de Brás Cubas', 'Machado de Assis'),
        candidate(3, 'Dom Casmurro', 'Machado de Assis'),
    ];

    it.each([
        ['torto', [1]],
        ['MACHADO', [2, 3]],
        ['itamar vieira', [1]],
        ['memorias', [2]],
        ['brás', [2]],
        ['  dom  ', [3]],
        ['inexistente', []],
    ])('finds the books matching %j', (query, ids) => {
        expect(
            matchCandidates(candidates, query).map((book) => book.id),
        ).toEqual(ids);
    });

    it('lists the first candidates when the query is blank', () => {
        expect(
            matchCandidates(candidates, '   ').map((book) => book.id),
        ).toEqual([1, 2, 3]);
    });

    it('caps the matches', () => {
        const many = Array.from(
            { length: MAX_CANDIDATE_MATCHES + 4 },
            (_, index) => candidate(index, `Livro ${index}`),
        );

        expect(matchCandidates(many, 'livro')).toHaveLength(
            MAX_CANDIDATE_MATCHES,
        );
    });
});

describe('positionLabel', () => {
    it.each([
        [1, '01'],
        [9, '09'],
        [12, '12'],
    ])('writes position %i as %j', (position, label) => {
        expect(positionLabel(position)).toBe(label);
    });
});

describe('moveItem', () => {
    const items = ['a', 'b', 'c'].map(
        (title, index) => ({ queue_item_id: index + 1, title }) as QueueEntry,
    );

    it('moves an item down and up without touching the others', () => {
        expect(moveItem(items, 0, 2).map((item) => item.title)).toEqual([
            'b',
            'c',
            'a',
        ]);
        expect(moveItem(items, 2, 0).map((item) => item.title)).toEqual([
            'c',
            'a',
            'b',
        ]);
    });

    it('leaves the original list unchanged', () => {
        moveItem(items, 0, 1);

        expect(items.map((item) => item.title)).toEqual(['a', 'b', 'c']);
    });
});

describe('totalPagesOf', () => {
    it('adds the page counts that are known', () => {
        const items = [
            { pages: 688, title: 'Duna' },
            { pages: null, title: 'Sem número' },
            { pages: 176, title: 'Vidas Secas' },
        ] as QueueEntry[];

        expect(totalPagesOf(items)).toBe(864);
    });

    it('is unknown when no entry has a page count', () => {
        expect(totalPagesOf([{ pages: null }] as QueueEntry[])).toBeNull();
    });
});
