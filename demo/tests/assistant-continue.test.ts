import { describe, expect, it } from 'vite-plus/test';
import { translateText } from '@/lib/i18n';
import { CONTINUE_MESSAGE, isContinuable } from '@/lib/assistant';

describe('continuing a stopped turn', () => {
    it.each(['timed_out', 'no_answer'] as const)(
        'offers to continue after %s',
        (outcome) => {
            expect(isContinuable(outcome)).toBe(true);
        },
    );

    it.each(['request_failed', 'error'] as const)(
        'does not offer to continue after %s',
        (outcome) => {
            expect(isContinuable(outcome)).toBe(false);
        },
    );

    it('sends the same follow-up in each language', () => {
        expect(translateText('pt_BR', CONTINUE_MESSAGE)).toBe(CONTINUE_MESSAGE);
        expect(translateText('en', CONTINUE_MESSAGE)).toBe(
            'Continue where you left off, with what you already looked up.',
        );
    });
});
