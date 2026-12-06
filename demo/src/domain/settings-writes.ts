import type { Locale } from '@/lib/i18n';
import { LOCALES } from '../shell/constants';
import { enumOf, requiredText } from '../support/form-input';
import type { FormErrors } from '../support/form-errors';

/**
 * UpdateSettingsRequest's locale: required, and one of the supported locales. When it is refused
 * the fallback is returned; the errors stop the save before it is used.
 */
export function readLocaleInput(
    body: Record<string, unknown>,
    errors: FormErrors,
    fallback: Locale,
): Locale {
    const locale = enumOf(body.locale, LOCALES);

    if (locale !== null) {
        return locale;
    }

    if (requiredText(body.locale) === '') {
        errors.add('locale', 'Escolha um idioma.');
    } else {
        errors.add('locale', 'Escolha um idioma da lista.');
    }

    return fallback;
}
