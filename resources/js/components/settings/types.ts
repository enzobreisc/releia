export type SettingsGoals = {
    yearly: number | null;
    daily: number | null;
};

export type GoogleBooksKeyStatus = {
    saved_ending: string | null;
    has_environment_key: boolean;
};

export type AssistantQualityOption = {
    value: string;
    label: string;
    description: string;
    model: string;
};

export type AssistantQualitySettings = {
    value: string;
    options: AssistantQualityOption[];
    model: string;
    pull_command: string;
};

export type AssistantModelAvailability =
    | 'ready'
    | 'server_unreachable'
    | 'model_missing';
