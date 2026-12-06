import { describe, expect, it } from 'vite-plus/test';
import { draftShelves, unmergedGroups } from '@/lib/shelf/setup';
import type { ShelfGroupingOption } from '@/types';

const grouping: ShelfGroupingOption = {
    value: 'genre',
    label: 'Gênero',
    groups: [
        { key: 'fiction', label: 'Ficção', count: 4 },
        { key: 'essay', label: 'Ensaio', count: 3 },
        { key: 'tech', label: 'Tecnologia', count: 2 },
        { key: 'poetry', label: 'Poesia', count: 1 },
    ],
};

describe('unmergedGroups', () => {
    it('leaves out the chosen groups that already belong to a merge', () => {
        const merges = [
            { name: 'Ficção + Ensaio', groupKeys: ['fiction', 'essay'] },
        ];

        expect(
            unmergedGroups(grouping, ['fiction', 'essay', 'tech'], merges).map(
                (group) => group.key,
            ),
        ).toEqual(['tech']);
    });

    it('keeps every chosen group when there are no merges', () => {
        expect(
            unmergedGroups(grouping, ['fiction', 'tech'], []).map(
                (group) => group.key,
            ),
        ).toEqual(['fiction', 'tech']);
    });

    it('ignores groups that are not chosen even when they are not merged', () => {
        expect(
            unmergedGroups(grouping, ['tech'], []).map((group) => group.key),
        ).toEqual(['tech']);
    });

    it('brings a group back once its merge is undone', () => {
        const chosen = ['fiction', 'essay', 'tech'];

        expect(
            unmergedGroups(grouping, chosen, [
                { name: 'Ficção + Ensaio', groupKeys: ['fiction', 'essay'] },
            ]).map((group) => group.key),
        ).toEqual(['tech']);
        expect(
            unmergedGroups(grouping, chosen, []).map((group) => group.key),
        ).toEqual(['fiction', 'essay', 'tech']);
    });
});

describe('draftShelves', () => {
    it('creates one shelf per unmerged chosen group next to the merged shelves', () => {
        const merges = [
            { name: 'Ficção + Ensaio', groupKeys: ['fiction', 'essay'] },
        ];

        expect(
            draftShelves(grouping, ['fiction', 'essay', 'tech'], merges),
        ).toEqual([
            { name: 'Ficção + Ensaio', groupKeys: ['fiction', 'essay'] },
            { name: 'Tecnologia', groupKeys: ['tech'] },
        ]);
    });

    it('does not repeat a merged group as a shelf of its own', () => {
        const merges = [
            { name: 'Tecnologia + Poesia', groupKeys: ['tech', 'poetry'] },
        ];

        expect(draftShelves(grouping, ['tech', 'poetry'], merges)).toEqual([
            { name: 'Tecnologia + Poesia', groupKeys: ['tech', 'poetry'] },
        ]);
    });
});
