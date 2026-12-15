export type Suggestion = {
    id: number;
    title: string;
    authors: string;
    cover_url: string | null;
    reason: string;
    pages: number | null;
    based_on: string | null;
    origin: 'same_author' | 'assistant' | null;
    has_editions: boolean;
};

export type SuggestionAvailability =
    | 'ready'
    | 'server_unreachable'
    | 'model_missing';
