import { translateText } from '@/lib/i18n';
import { ONLY_IN_APP_PAGE } from '../shell/constants';
import {
    appendEntries,
    conversationTitleOf,
    startConversation,
} from '../domain/chat-writes';
import { removeRows } from '../domain/cascade';
import { createReadModel } from '../domain/read-model';
import {
    conversationPageProps,
    IDLE_TURN,
} from '../presenters/assistant-conversation';
import { assistantStartPageProps } from '../presenters/assistant-start';
import {
    json,
    redirect,
    render,
    route,
    type RouteContext,
} from '../server/router';
import type { ChatConversationRow, DemoState } from '../state/types';
import { localDateTime } from '../state/dates';
import { requiredText } from '../support/form-input';
import { checkMaxLength, FormErrors } from '../support/form-errors';
import { bookIdOf, integerOrNull } from './route-input';
import { formRefusable } from './flash';

const ASSISTANT_PATH = '/assistant';
const CONVERSATION_PATH = '/assistant/{conversation}';
const NOT_FOUND_TITLE = 'Página não encontrada';
const DEMO_NOTE =
    'A demonstração não roda o modelo local. No app instalado, o Assistente responde com a sua biblioteca de verdade.';
/** Matches InputLimits::CHAT_MESSAGE on the server. */
const MESSAGE_MAX_LENGTH = 1000;

type Params = RouteContext['params'];

function conversationOf(
    state: DemoState,
    params: Params,
): ChatConversationRow | undefined {
    const id = integerOrNull(params.conversation);

    return state.tables.chat_conversations.find((row) => row.id === id);
}

function notFound(context: RouteContext) {
    return json(
        { message: translateText(context.locale, NOT_FOUND_TITLE) },
        404,
    );
}

/** StoreAssistantMessageRequest: the trimmed message, which is not blank and fits the limit. */
function messageOf(errors: FormErrors, value: unknown): string {
    const text = requiredText(value);

    if (text === '') {
        errors.add('text', 'Escreva uma mensagem.');

        return '';
    }

    checkMaxLength(
        errors,
        'text',
        text,
        MESSAGE_MAX_LENGTH,
        'A mensagem pode ter até :max caracteres.',
    );

    return text;
}

/** StoreAssistantMessageRequest: book_id is optional, and when given it is the id of a book that exists. */
function optionalBookIdOf(
    state: DemoState,
    errors: FormErrors,
    value: unknown,
): number | null {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    return bookIdOf(state, errors, value);
}

/**
 * The demo answers with its own note instead of the model: the message and that note are stored
 * as a turn, without tool chips, so the thread looks as the app's does after an answer.
 */
function answerWithDemoNote(
    state: DemoState,
    conversationId: number,
    text: string,
): void {
    appendEntries(
        state,
        conversationId,
        [
            { role: 'user', content: text },
            {
                role: 'assistant',
                content: translateText(state.runtime.locale, DEMO_NOTE),
            },
        ],
        new Date(),
    );
}

function conversationPath(conversationId: number): string {
    return `${ASSISTANT_PATH}/${conversationId}`;
}

/** The message typed on the start page starts a new conversation, which opens with the demo note. */
function startFromStartPage(context: RouteContext) {
    const { state, body, locale } = context;
    const errors = new FormErrors(locale);
    const text = messageOf(errors, body.text);
    const bookId = optionalBookIdOf(state, errors, body.book_id);

    errors.throwIfAny();

    const conversation = startConversation(
        state,
        conversationTitleOf(text),
        bookId,
        new Date(),
    );

    answerWithDemoNote(state, conversation.id, text);

    return redirect(conversationPath(conversation.id));
}

function sendInConversation(context: RouteContext) {
    const { state, params, body, locale } = context;
    const conversation = conversationOf(state, params);

    if (conversation === undefined) {
        return notFound(context);
    }

    const errors = new FormErrors(locale);
    const text = messageOf(errors, body.text);

    errors.throwIfAny();
    answerWithDemoNote(state, conversation.id, text);

    return redirect(conversationPath(conversation.id));
}

route('GET', ASSISTANT_PATH, ({ state, query, today }) =>
    render(
        'assistant',
        assistantStartPageProps(
            createReadModel(state, today, new Date()),
            integerOrNull(query.get('book')),
        ),
    ),
);

route('POST', ASSISTANT_PATH, (context) =>
    formRefusable(() => startFromStartPage(context)),
);

route('GET', CONVERSATION_PATH, (context) => {
    const { state, params, today } = context;
    const conversation = conversationOf(state, params);

    if (conversation === undefined) {
        return render(ONLY_IN_APP_PAGE, {});
    }

    return render(
        'assistant-conversation',
        conversationPageProps(
            createReadModel(state, today, new Date()),
            conversation,
        ),
    );
});

route('GET', `${CONVERSATION_PATH}/turn`, (context) => {
    const conversation = conversationOf(context.state, context.params);

    return conversation === undefined ? notFound(context) : json(IDLE_TURN);
});

route('POST', `${CONVERSATION_PATH}/messages`, (context) =>
    formRefusable(() => sendInConversation(context)),
);

route('DELETE', `${CONVERSATION_PATH}/book`, (context) => {
    const { state, params } = context;
    const conversation = conversationOf(state, params);

    if (conversation === undefined) {
        return notFound(context);
    }

    conversation.book_id = null;
    conversation.updated_at = localDateTime(new Date());

    return redirect(conversationPath(conversation.id));
});

route('DELETE', CONVERSATION_PATH, (context) => {
    const { state, params } = context;
    const conversation = conversationOf(state, params);

    if (conversation === undefined) {
        return notFound(context);
    }

    removeRows(state, 'chat_conversations', new Set([conversation.id]));

    return redirect(ASSISTANT_PATH);
});
