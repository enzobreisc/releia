import { afterAll, beforeEach, describe, expect, it } from 'vite-plus/test';
import {
    type ServedResponse,
    resetDemoState,
    restoreClock,
    sendRequest,
} from './harness';

const SETTINGS_PATH = '/settings';

afterAll(() => {
    restoreClock();
});

beforeEach(() => {
    resetDemoState({ locale: 'en' });
});

function toastOf(response: ServedResponse): { title: string } | null {
    return (response.page?.props.toast ?? null) as { title: string } | null;
}

function settingsProps(): Record<string, unknown> {
    return sendRequest({ url: SETTINGS_PATH }).page?.props ?? {};
}

function saveSettings(body: Record<string, unknown>): ServedResponse {
    return sendRequest({
        method: 'PUT',
        url: SETTINGS_PATH,
        body,
        currentPath: SETTINGS_PATH,
    });
}

describe('settings update', () => {
    it('saves both goals and clears them when they are left blank', () => {
        saveSettings({ yearly_goal: '30', daily_goal: '20', locale: 'en' });

        expect(settingsProps().goals).toEqual({ yearly: 30, daily: 20 });

        saveSettings({ yearly_goal: '', daily_goal: '', locale: 'en' });

        expect(settingsProps().goals).toEqual({ yearly: null, daily: null });
    });

    it('applies the saved locale before it translates the toast', () => {
        const response = saveSettings({ locale: 'pt_BR' });

        expect(toastOf(response)?.title).toBe('Ajustes salvos');
    });

    it('confirms in English when the language stays English', () => {
        expect(toastOf(saveSettings({ locale: 'en' }))?.title).toBe(
            'Settings saved',
        );
    });

    it('refuses a locale outside the list, in the language being used', () => {
        const response = saveSettings({ locale: 'fr' });

        expect(response.page?.props.errors).toEqual({
            locale: 'Choose a language from the list.',
        });
    });
});

describe('assistant quality update', () => {
    function saveQuality(quality: string): ServedResponse {
        return sendRequest({
            method: 'PUT',
            url: `${SETTINGS_PATH}/assistant-quality`,
            body: { quality },
            currentPath: SETTINGS_PATH,
        });
    }

    it('saves the chosen quality and shows its model', () => {
        const response = saveQuality('high');

        expect(toastOf(response)?.title).toBe('Assistant quality saved');
        expect(settingsProps().assistant_quality).toMatchObject({
            value: 'high',
            model: 'qwen3.5:4b',
            pull_command: 'ollama pull qwen3.5:4b',
        });
    });

    it('refuses a quality outside the list', () => {
        const response = saveQuality('huge');

        expect(response.page?.props.errors).toEqual({
            quality: 'Choose a quality from the list.',
        });
    });
});
