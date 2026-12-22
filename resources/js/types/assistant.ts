import type { SuggestionAvailability } from './suggestions';

export type ProposalKind =
    | 'add_to_queue'
    | 'add_to_shopping'
    | 'mark_want_to_read'
    | 'save_suggestion'
    | 'rate_book'
    | 'change_status'
    | 'add_note'
    | 'set_goal';

export type ProposalStatus = 'pending' | 'confirmed' | 'discarded';

export type AssistantProposal = {
    id: number;
    kind: ProposalKind;
    status: ProposalStatus;
    label: string;
    title: string;
    author: string | null;
    detail: string | null;
};

export type AssistantBook = {
    id: number;
    title: string;
    authors: string;
    cover_url: string | null;
    status: string | null;
    status_label: string | null;
};

export type OpenBook = {
    id: number;
    title: string;
    authors: string;
};

export type ProposalActions = {
    isBusy: boolean;
    onConfirm: (ids: number[]) => void;
    onDiscard: (ids: number[]) => void;
};

export type ChatMessage =
    | {
          role: 'user';
          text: string;
          tools: string[];
      }
    | {
          role: 'assistant';
          text: string;
          tools: string[];
          books: AssistantBook[];
          proposals: AssistantProposal[];
      };

export type TurnStatus = 'idle' | 'running' | 'done';

export type TurnOutcome =
    | 'answered'
    | 'no_answer'
    | 'timed_out'
    | 'request_failed'
    | 'model_unavailable'
    | 'error';

export type AssistantTurn = {
    status: TurnStatus;
    text: string | null;
    steps: string[];
    partial: string;
    outcome: TurnOutcome | null;
    availability: SuggestionAvailability | null;
};

export type ConversationCard = {
    id: number;
    title: string;
    updated_at: string;
};
