import { describe, expect, it } from 'vite-plus/test';
import { conversationTitleOf } from '../src/domain/chat-writes';

describe('conversationTitleOf', () => {
    it('squishes the message onto one line', () => {
        expect(conversationTitleOf('  Quais\n livros   de Machado ')).toBe(
            'Quais livros de Machado',
        );
    });

    it('cuts a long message to 60 characters with an ellipsis', () => {
        const title = conversationTitleOf(`${'a'.repeat(59)} b c`);

        expect(title).toBe(`${'a'.repeat(59)}…`);
    });
});
