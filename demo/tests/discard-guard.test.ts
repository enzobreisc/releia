import { describe, expect, it } from 'vite-plus/test';
import { nextCloseStep } from '@/lib/discard-guard';

describe('nextCloseStep', () => {
    it('closes a clean dialog at once on Escape or on its controls', () => {
        expect(
            nextCloseStep({ isDirty: false, isConfirming: false }, 'escape'),
        ).toBe('close');
        expect(
            nextCloseStep({ isDirty: false, isConfirming: false }, 'control'),
        ).toBe('close');
    });

    it('asks for confirmation before closing a dialog with unsaved input', () => {
        expect(
            nextCloseStep({ isDirty: true, isConfirming: false }, 'escape'),
        ).toBe('confirm');
        expect(
            nextCloseStep({ isDirty: true, isConfirming: false }, 'control'),
        ).toBe('confirm');
    });

    it('goes back to editing when Escape is pressed on the confirmation', () => {
        expect(
            nextCloseStep({ isDirty: true, isConfirming: true }, 'escape'),
        ).toBe('edit');
    });

    it('keeps asking when a control is pressed again while confirming', () => {
        expect(
            nextCloseStep({ isDirty: true, isConfirming: true }, 'control'),
        ).toBe('confirm');
    });

    it('closes when the input was reverted while the confirmation was shown', () => {
        expect(
            nextCloseStep({ isDirty: false, isConfirming: true }, 'control'),
        ).toBe('close');
    });
});
