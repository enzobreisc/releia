import type { GoogleBooksKeyStatus } from '@/components/settings/types';
import type { Option } from '@/types';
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
        assistant_model: OLLAMA_MODEL,
    };
}
