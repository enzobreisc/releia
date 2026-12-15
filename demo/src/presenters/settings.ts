import type {
    AssistantQualitySettings,
    GoogleBooksKeyStatus,
} from '@/components/settings/types';
import { translateText, type Locale } from '@/lib/i18n';
import type { Option } from '@/types';
import {
    ASSISTANT_QUALITIES,
    assistantQualityOf,
    type AssistantQuality,
} from '../domain/assistant-quality';
import { goalsOf } from '../domain/goals';
import type { ReadModel } from '../domain/read-model';
import { LOCALE_NAMES } from '../shell/constants';
import { OLLAMA_MODEL } from '../support/ollama-model';

/**
 * The export was recorded with a Google Books key in the environment and none saved. The
 * demo has no key form, so the settings page shows that same setup.
 */
const GOOGLE_BOOKS_KEY_STATE: GoogleBooksKeyStatus = {
    saved_ending: null,
    has_environment_key: true,
};

/** The demo runs no model; these are the defaults of config/services.php, which the export uses. */
const QUALITIES: Record<
    AssistantQuality,
    { label: string; description: string; model: string }
> = {
    standard: {
        label: 'Padrão',
        description: 'Rápido e leve.',
        model: OLLAMA_MODEL,
    },
    high: {
        label: 'Alta',
        description: 'Respostas melhores, usa mais memória e é mais lento.',
        model: 'qwen3.5:4b',
    },
};

function assistantQualityProps(
    model: ReadModel,
    locale: Locale,
): AssistantQualitySettings {
    const value = assistantQualityOf(model);

    return {
        value,
        options: ASSISTANT_QUALITIES.map((quality) => ({
            value: quality,
            label: translateText(locale, QUALITIES[quality].label),
            description: translateText(locale, QUALITIES[quality].description),
            model: QUALITIES[quality].model,
        })),
        model: QUALITIES[value].model,
        pull_command: `ollama pull ${QUALITIES[value].model}`,
    };
}

function localeOptions(): Option[] {
    return Object.entries(LOCALE_NAMES).map(([value, label]) => ({
        value,
        label,
    }));
}

export function settingsProps(model: ReadModel) {
    return {
        locales: localeOptions(),
        goals: goalsOf(model),
        google_books_key: GOOGLE_BOOKS_KEY_STATE,
        assistant_quality: assistantQualityProps(model, model.locale),
    };
}
