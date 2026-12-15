export type SettingsGoals = {
    yearly: number | null;
    daily: number | null;
};

export type GoogleBooksKeyStatus = {
    saved_ending: string | null;
    has_environment_key: boolean;
};

export type AssistantModelAvailability =
    | 'ready'
    | 'server_unreachable'
    | 'model_missing';
