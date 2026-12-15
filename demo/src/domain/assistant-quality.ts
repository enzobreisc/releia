import type { FormErrors } from '../support/form-errors';
import { enumOf, requiredText } from '../support/form-input';
import type { DemoState } from '../state/types';
import type { ReadModel } from './read-model';
import { readSetting, writeSetting } from './settings';

const QUALITY_KEY = 'assistant.quality';

export const ASSISTANT_QUALITIES = ['standard', 'high'] as const;

export type AssistantQuality = (typeof ASSISTANT_QUALITIES)[number];

/** AssistantModelChoice::quality: standard unless a known quality is stored. */
export function assistantQualityOf(model: ReadModel): AssistantQuality {
    return (
        enumOf(readSetting(model, QUALITY_KEY), ASSISTANT_QUALITIES) ??
        'standard'
    );
}

export function saveAssistantQuality(
    state: DemoState,
    quality: AssistantQuality,
    day: string,
): void {
    writeSetting(state, QUALITY_KEY, quality, day);
}

/** UpdateAssistantQualityRequest: required, and one of the known qualities. */
export function readQualityInput(
    body: Record<string, unknown>,
    errors: FormErrors,
): AssistantQuality {
    const quality = enumOf(body.quality, ASSISTANT_QUALITIES);

    if (quality !== null) {
        return quality;
    }

    if (requiredText(body.quality) === '') {
        errors.add('quality', 'Escolha uma qualidade.');
    } else {
        errors.add('quality', 'Escolha uma qualidade da lista.');
    }

    return 'standard';
}
