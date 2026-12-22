import type { BookCard, Candidate } from '@/types';

export type ScanOutcome = 'waiting' | 'invalid' | 'owned' | 'found' | 'unknown';

export type QuickLogAddProps = {
    outcome: ScanOutcome;
    isbn: string | null;
    candidate: Candidate | null;
    owned: BookCard | null;
    added: BookCard[];
};
