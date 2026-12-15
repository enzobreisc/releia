import { afterAll, describe, expect, it } from 'vite-plus/test';
import { translateText, type Locale } from '@/lib/i18n';
import { navGroups } from '@/lib/navigation';
import { ONLY_IN_APP_PAGE } from '../src/shell/constants';
import { getState } from '../src/state/store';
import type { DemoState } from '../src/state/types';
import {
    type GoldenLocale,
    resetDemoState,
    restoreClock,
    sendRequest,
} from './harness';

const ASSISTANT_TITLE = 'Coloca Ensaio sobre a cegueira na fila';
const MACHADO_TITLE = 'Quais livros de Machado de Assis eu tenho?';
const QUEUE_TITLE = 'Adicionado à fila.';
const DEMO_NOTE_PT = 'A demonstração não roda o modelo local.';
const MESSAGE_LIMIT = 1000;

type LocaleCase = { locale: GoldenLocale; appLocale: Locale };

const LOCALE_CASES: readonly LocaleCase[] = [
    { locale: 'pt-BR', appLocale: 'pt_BR' },
    { locale: 'en', appLocale: 'en' },
];

afterAll(() => {
    restoreClock();
});

function conversationIdOf(state: DemoState, title: string): number {
    const conversation = state.tables.chat_conversations.find(
        (row) => row.title === title,
    );

    if (conversation === undefined) {
        throw new Error(`No conversation titled ${title}.`);
    }

    return conversation.id;
}

function proposalOf(state: DemoState, title: string) {
    const proposal = state.tables.chat_proposals.find(
        (row) => row.title === title,
    );

    if (proposal === undefined) {
        throw new Error(`No proposal for ${title}.`);
    }

    return proposal;
}

describe('the assistant navigation', () => {
    it('links to the assistant home from the sidebar', () => {
        const items = navGroups.flatMap((group) => group.items ?? []);

        expect(items).toContainEqual(
            expect.objectContaining({
                title: 'Assistente',
                href: '/assistant',
            }),
        );
    });
});

describe('sending from the assistant', () => {
    it('starts a conversation from the start page and answers with the demo note', () => {
        resetDemoState({ locale: 'pt-BR' });

        const response = sendRequest({
            method: 'POST',
            url: '/assistant',
            body: { text: '  Quero ler algo  curto  ' },
            currentPath: '/assistant',
        });
        const { tables } = getState();
        const created = tables.chat_conversations.at(-1);
        const entries = tables.chat_entries.filter(
            (entry) => entry.chat_conversation_id === created?.id,
        );

        expect(response.page?.component).toBe('assistant-conversation');
        expect(created?.title).toBe('Quero ler algo curto');
        expect(entries.map((entry) => entry.role)).toEqual([
            'user',
            'assistant',
        ]);
        expect(entries[1]?.content).toContain(DEMO_NOTE_PT);
    });

    it('answers in the same conversation from its page', () => {
        resetDemoState({ locale: 'pt-BR' });

        const conversationId = conversationIdOf(getState(), MACHADO_TITLE);
        const before = getState().tables.chat_entries.length;

        sendRequest({
            method: 'POST',
            url: `/assistant/${conversationId}/messages`,
            body: { text: 'Obrigado' },
            currentPath: `/assistant/${conversationId}`,
        });

        expect(getState().tables.chat_entries.length).toBe(before + 2);
    });

    it.each(LOCALE_CASES)(
        'refuses a blank message with an error on the field in $locale',
        ({ locale, appLocale }) => {
            resetDemoState({ locale });

            const response = sendRequest({
                method: 'POST',
                url: '/assistant',
                body: { text: '   ' },
                currentPath: '/assistant',
            });

            expect(response.page?.props.errors).toEqual({
                text: translateText(appLocale, 'Escreva uma mensagem.'),
            });
            expect(getState().tables.chat_conversations.length).toBe(2);
        },
    );

    it.each(LOCALE_CASES)(
        'refuses a message over the limit with an error on the field in $locale',
        ({ locale, appLocale }) => {
            resetDemoState({ locale });

            const response = sendRequest({
                method: 'POST',
                url: '/assistant',
                body: { text: 'a'.repeat(MESSAGE_LIMIT + 1) },
                currentPath: '/assistant',
            });

            expect(response.page?.props.errors).toEqual({
                text: translateText(
                    appLocale,
                    'A mensagem pode ter até :max caracteres.',
                    { max: MESSAGE_LIMIT },
                ),
            });
            expect(getState().tables.chat_conversations.length).toBe(2);
        },
    );

    it('starts a conversation from a message of exactly the limit', () => {
        resetDemoState({ locale: 'pt-BR' });

        const before = getState().tables.chat_conversations.length;
        const response = sendRequest({
            method: 'POST',
            url: '/assistant',
            body: { text: 'a'.repeat(MESSAGE_LIMIT) },
            currentPath: '/assistant',
        });
        const { tables } = getState();
        const created = tables.chat_conversations.at(-1);
        const userEntry = tables.chat_entries.find(
            (entry) =>
                entry.chat_conversation_id === created?.id &&
                entry.role === 'user',
        );

        expect(response.page?.component).toBe('assistant-conversation');
        expect(tables.chat_conversations.length).toBe(before + 1);
        expect(userEntry?.content).toHaveLength(MESSAGE_LIMIT);
    });
});

describe('the assistant turn and conversation endpoints', () => {
    it('always reports an idle turn', () => {
        resetDemoState({ locale: 'pt-BR' });

        const conversationId = conversationIdOf(getState(), MACHADO_TITLE);
        const response = sendRequest({
            url: `/assistant/${conversationId}/turn`,
        });

        expect(JSON.parse(response.body)).toEqual({
            status: 'idle',
            text: null,
            steps: [],
            partial: '',
            outcome: null,
            availability: null,
        });
    });

    it('deletes a conversation with its messages and proposals', () => {
        resetDemoState({ locale: 'pt-BR' });

        const conversationId = conversationIdOf(getState(), ASSISTANT_TITLE);
        const response = sendRequest({
            method: 'DELETE',
            url: `/assistant/${conversationId}`,
            currentPath: `/assistant/${conversationId}`,
        });
        const { tables } = getState();

        expect(response.page?.component).toBe('assistant');
        expect(
            tables.chat_conversations.some((row) => row.id === conversationId),
        ).toBe(false);
        expect(
            tables.chat_entries.some(
                (row) => row.chat_conversation_id === conversationId,
            ),
        ).toBe(false);
        expect(tables.chat_proposals).toHaveLength(0);
    });

    it('answers 404 for a conversation that does not exist', () => {
        resetDemoState({ locale: 'pt-BR' });

        expect(sendRequest({ url: '/assistant/999/turn' }).status).toBe(404);
    });

    it('answers 404 when sending a message to a conversation that does not exist', () => {
        resetDemoState({ locale: 'pt-BR' });

        const response = sendRequest({
            method: 'POST',
            url: '/assistant/999/messages',
            body: { text: 'Obrigado' },
            currentPath: '/assistant/999',
        });

        expect(response.status).toBe(404);
    });

    it('answers 404 when deleting a conversation that does not exist', () => {
        resetDemoState({ locale: 'pt-BR' });

        const response = sendRequest({
            method: 'DELETE',
            url: '/assistant/999',
            currentPath: '/assistant/999',
        });

        expect(response.status).toBe(404);
    });

    it('renders the only-in-app page for a conversation that does not exist', () => {
        resetDemoState({ locale: 'pt-BR' });

        const response = sendRequest({ url: '/assistant/999' });

        expect(response.status).toBe(200);
        expect(response.page?.component).toBe(ONLY_IN_APP_PAGE);
    });

    it.each(LOCALE_CASES)(
        'refuses a blank message on an existing conversation in $locale',
        ({ locale, appLocale }) => {
            resetDemoState({ locale });

            const conversationId = conversationIdOf(getState(), MACHADO_TITLE);
            const before = getState().tables.chat_entries.length;
            const response = sendRequest({
                method: 'POST',
                url: `/assistant/${conversationId}/messages`,
                body: { text: '   ' },
                currentPath: `/assistant/${conversationId}`,
            });

            expect(response.page?.props.errors).toEqual({
                text: translateText(appLocale, 'Escreva uma mensagem.'),
            });
            expect(getState().tables.chat_entries.length).toBe(before);
        },
    );

    it.each(LOCALE_CASES)(
        'refuses a message over the limit on an existing conversation in $locale',
        ({ locale, appLocale }) => {
            resetDemoState({ locale });

            const conversationId = conversationIdOf(getState(), MACHADO_TITLE);
            const before = getState().tables.chat_entries.length;
            const response = sendRequest({
                method: 'POST',
                url: `/assistant/${conversationId}/messages`,
                body: { text: 'a'.repeat(MESSAGE_LIMIT + 1) },
                currentPath: `/assistant/${conversationId}`,
            });

            expect(response.page?.props.errors).toEqual({
                text: translateText(
                    appLocale,
                    'A mensagem pode ter até :max caracteres.',
                    { max: MESSAGE_LIMIT },
                ),
            });
            expect(getState().tables.chat_entries.length).toBe(before);
        },
    );
});

describe('confirming and discarding proposals', () => {
    it('adds the book to the queue and confirms the proposal with its position', () => {
        resetDemoState({ locale: 'pt-BR' });

        const proposal = proposalOf(getState(), 'Ensaio sobre a cegueira');
        const conversationId = proposal.chat_conversation_id;
        const response = sendRequest({
            method: 'POST',
            url: '/assistant/proposals/confirm',
            body: { ids: [proposal.id] },
            currentPath: `/assistant/${conversationId}`,
        });
        const { tables } = getState();
        const queued = tables.queue_items.find(
            (item) => item.book_id === proposal.book_id,
        );

        expect(queued?.position).toBe(4);
        expect(proposalOf(getState(), proposal.title)).toMatchObject({
            status: 'confirmed',
            result: '{"position":4}',
        });
        expect(response.page?.props.toast).toMatchObject({
            kind: 'success',
            title: QUEUE_TITLE,
            undo: null,
        });
        expect(response.page?.props.messages).toMatchObject([
            expect.anything(),
            { proposals: [{ status: 'confirmed', detail: 'posição 4' }] },
        ]);
    });

    it('refuses a proposal whose book has left the library, and keeps the reason', () => {
        resetDemoState({ locale: 'pt-BR' });

        const proposal = proposalOf(getState(), 'Ensaio sobre a cegueira');

        sendRequest({
            method: 'DELETE',
            url: `/library/${proposal.book_id}`,
            currentPath: '/library',
        });
        const response = sendRequest({
            method: 'POST',
            url: '/assistant/proposals/confirm',
            body: { ids: [proposal.id] },
            currentPath: '/library',
        });

        expect(response.page?.props.toast).toMatchObject({
            kind: 'error',
            title: 'Não foi possível confirmar: o livro não existe mais.',
        });
        expect(proposalOf(getState(), proposal.title)).toMatchObject({
            status: 'discarded',
            book_id: null,
            result: '{"reason":"book_missing"}',
        });
    });

    it('discards the proposal without touching the queue', () => {
        resetDemoState({ locale: 'pt-BR' });

        const proposal = proposalOf(getState(), 'Ensaio sobre a cegueira');
        const queueBefore = getState().tables.queue_items.length;

        sendRequest({
            method: 'POST',
            url: '/assistant/proposals/discard',
            body: { ids: [proposal.id] },
            currentPath: `/assistant/${proposal.chat_conversation_id}`,
        });

        expect(proposalOf(getState(), proposal.title).status).toBe('discarded');
        expect(getState().tables.queue_items.length).toBe(queueBefore);
    });

    it('does nothing when the selected proposal is no longer pending', () => {
        resetDemoState({ locale: 'pt-BR' });

        const proposal = proposalOf(getState(), 'Ensaio sobre a cegueira');

        sendRequest({
            method: 'POST',
            url: '/assistant/proposals/discard',
            body: { ids: [proposal.id] },
            currentPath: `/assistant/${proposal.chat_conversation_id}`,
        });
        const response = sendRequest({
            method: 'POST',
            url: '/assistant/proposals/confirm',
            body: { ids: [proposal.id] },
            currentPath: `/assistant/${proposal.chat_conversation_id}`,
        });

        expect(response.page?.props.toast).toBeNull();
        expect(proposalOf(getState(), proposal.title).status).toBe('discarded');
    });
});
