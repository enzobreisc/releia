import { localDateTime } from '../state/dates';
import type {
    ChatConversationRow,
    ChatEntryRow,
    DemoState,
} from '../state/types';
import { nextRowId } from './queue-writes';

const TITLE_LENGTH = 60;
const TITLE_ELLIPSIS = '…';

type NewChatEntry = {
    role: ChatEntryRow['role'];
    content: string;
};

/** ChatConversationService::titleFrom: the message in one line, cut to 60 characters with an ellipsis. */
export function conversationTitleOf(message: string): string {
    const line = message.trim().replace(/\s+/g, ' ');
    const characters = Array.from(line);

    if (characters.length <= TITLE_LENGTH) {
        return line;
    }

    return `${characters.slice(0, TITLE_LENGTH).join('').trimEnd()}${TITLE_ELLIPSIS}`;
}

export function startConversation(
    state: DemoState,
    title: string,
    bookId: number | null,
    now: Date,
): ChatConversationRow {
    const { chat_conversations: conversations } = state.tables;
    const stamp = localDateTime(now);
    const conversation = {
        id: nextRowId(conversations),
        title,
        book_id: bookId,
        created_at: stamp,
        updated_at: stamp,
    };

    conversations.push(conversation);

    return conversation;
}

/** Stores the entries in order and touches the conversation, as ChatConversationService::append does. */
export function appendEntries(
    state: DemoState,
    conversationId: number,
    entries: readonly NewChatEntry[],
    now: Date,
): void {
    const { tables } = state;
    const stamp = localDateTime(now);

    for (const entry of entries) {
        tables.chat_entries.push({
            id: nextRowId(tables.chat_entries),
            chat_conversation_id: conversationId,
            role: entry.role,
            content: entry.content,
            tool_calls: null,
            tool_name: null,
            created_at: stamp,
        });
    }

    const conversation = tables.chat_conversations.find(
        (row) => row.id === conversationId,
    );

    if (conversation !== undefined) {
        conversation.updated_at = stamp;
    }
}
