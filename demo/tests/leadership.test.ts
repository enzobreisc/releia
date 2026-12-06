import { describe, expect, it } from 'vite-plus/test';
import { describeLeadership } from '@/lib/leadership';

describe('describeLeadership', () => {
    it('has no leadership without entries', () => {
        expect(describeLeadership([], 0)).toEqual({ kind: 'none' });
    });

    it('names a single clear leader', () => {
        expect(
            describeLeadership(
                [
                    { label: 'Ficção', count: 3 },
                    { label: 'Romance', count: 1 },
                ],
                2,
            ),
        ).toEqual({
            kind: 'leader',
            leader: { label: 'Ficção', count: 3 },
            othersAllSingle: true,
        });
    });

    it('does not flag the others as single when one of them has more than one', () => {
        expect(
            describeLeadership(
                [
                    { label: 'Ficção', count: 3 },
                    { label: 'Romance', count: 2 },
                    { label: 'História', count: 1 },
                ],
                3,
            ),
        ).toMatchObject({ kind: 'leader', othersAllSingle: false });
    });

    it('treats a single genre as a leader without others', () => {
        expect(describeLeadership([{ label: 'Ficção', count: 1 }], 1)).toEqual({
            kind: 'leader',
            leader: { label: 'Ficção', count: 1 },
            othersAllSingle: false,
        });
    });

    it('pairs exactly two genres tied at the top', () => {
        expect(
            describeLeadership(
                [
                    { label: 'Ficção', count: 2 },
                    { label: 'Romance', count: 2 },
                    { label: 'História', count: 1 },
                ],
                3,
            ),
        ).toEqual({
            kind: 'pair',
            first: { label: 'Ficção', count: 2 },
            second: { label: 'Romance', count: 2 },
            count: 2,
        });
    });

    it('counts three or more genres tied at the top, not all of them', () => {
        expect(
            describeLeadership(
                [
                    { label: 'Ficção', count: 2 },
                    { label: 'Romance', count: 2 },
                    { label: 'Poesia', count: 2 },
                    { label: 'História', count: 1 },
                ],
                4,
            ),
        ).toEqual({ kind: 'tied', tiedCount: 3, count: 2 });
    });

    it('reports that nothing stands out when every genre is tied', () => {
        expect(
            describeLeadership(
                [
                    { label: 'Ficção', count: 1 },
                    { label: 'Romance', count: 1 },
                    { label: 'História', count: 1 },
                ],
                3,
            ),
        ).toEqual({ kind: 'allTied', count: 1 });
    });

    it('reports exactly two tied genres as all tied rather than a pair', () => {
        expect(
            describeLeadership(
                [
                    { label: 'Ficção', count: 2 },
                    { label: 'Romance', count: 2 },
                ],
                2,
            ),
        ).toEqual({ kind: 'allTied', count: 2 });
    });

    it('counts the authors tied at the top against all authors of the period', () => {
        expect(
            describeLeadership(
                [
                    { label: 'Ana', count: 2 },
                    { label: 'Bruno', count: 2 },
                ],
                5,
            ),
        ).toEqual({
            kind: 'pair',
            first: { label: 'Ana', count: 2 },
            second: { label: 'Bruno', count: 2 },
            count: 2,
        });
    });

    it('reports all authors tied when the tied authors are every author of the period', () => {
        expect(
            describeLeadership(
                [
                    { label: 'Ana', count: 2 },
                    { label: 'Bruno', count: 2 },
                ],
                2,
            ),
        ).toEqual({ kind: 'allTied', count: 2 });
    });
});
