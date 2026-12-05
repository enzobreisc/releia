import en from '../../../lang/en.json';

export type Locale = 'pt_BR' | 'en';

export type TranslationKey = keyof typeof en;

export type Replacements = Record<string, string | number>;

const ENGLISH_MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'May',
    'Jun',
    'Jul',
    'Aug',
    'Sep',
    'Oct',
    'Nov',
    'Dec',
];

const PORTUGUESE_MONTHS = [
    'jan',
    'fev',
    'mar',
    'abr',
    'mai',
    'jun',
    'jul',
    'ago',
    'set',
    'out',
    'nov',
    'dez',
];

const dictionaries: Record<Locale, Record<string, string>> = {
    pt_BR: {},
    en,
};

function fillReplacements(text: string, replacements?: Replacements): string {
    if (replacements === undefined) {
        return text;
    }

    return text.replace(/:(\w+)/g, (match, name: string) =>
        name in replacements ? String(replacements[name]) : match,
    );
}

/** Portuguese is the source language: its keys are the text itself. */
export function translateText(
    locale: Locale,
    text: string,
    replacements?: Replacements,
): string {
    return fillReplacements(dictionaries[locale][text] ?? text, replacements);
}

export function translate(
    locale: Locale,
    key: TranslationKey,
    replacements?: Replacements,
): string {
    return translateText(locale, key, replacements);
}

export function pluralWord(
    locale: Locale,
    count: number,
    one: TranslationKey,
    many: TranslationKey,
): string {
    return translate(locale, count === 1 ? one : many);
}

export function plural(
    locale: Locale,
    languageTag: string,
    count: number,
    one: TranslationKey,
    many: TranslationKey,
): string {
    return `${formatNumber(languageTag, count)} ${pluralWord(locale, count, one, many)}`;
}

/** "2º" or "2ª" (pt-BR, by grammatical gender) or "2nd" (en). */
export function ordinal(
    locale: Locale,
    number: number,
    gender: 'masculine' | 'feminine' = 'masculine',
): string {
    if (locale !== 'en') {
        return `${number}${gender === 'feminine' ? 'ª' : 'º'}`;
    }

    const lastTwoDigits = number % 100;
    const suffixes: Record<number, string> = { 1: 'st', 2: 'nd', 3: 'rd' };
    const suffix =
        lastTwoDigits >= 11 && lastTwoDigits <= 13
            ? 'th'
            : (suffixes[number % 10] ?? 'th');

    return `${number}${suffix}`;
}

export function monthNames(locale: Locale): string[] {
    return locale === 'en' ? ENGLISH_MONTHS : PORTUGUESE_MONTHS;
}

/** "2026-10-14" becomes "14 out" (pt-BR) or "Oct 14" (en). */
export function shortDate(locale: Locale, date: string): string {
    const [, month, day] = date.split('-');
    const name = monthNames(locale)[Number(month) - 1];

    return locale === 'en'
        ? `${name} ${Number(day)}`
        : `${Number(day)} ${name}`;
}

/** "2026-10-14" becomes "14 out 2026" (pt-BR) or "Oct 14, 2026" (en). */
export function fullDate(locale: Locale, date: string): string {
    const [year] = date.split('-');

    return locale === 'en'
        ? `${shortDate(locale, date)}, ${year}`
        : `${shortDate(locale, date)} ${year}`;
}

/** "2026-10-14" becomes "out 2026" (pt-BR) or "Oct 2026" (en). */
export function monthYear(locale: Locale, date: string): string {
    const [year, month] = date.split('-');

    return `${monthNames(locale)[Number(month) - 1]} ${year}`;
}

/** "2026-10-14" becomes "14/10/2026" (pt-BR) or "10/14/2026" (en). */
export function longDate(locale: Locale, date: string): string {
    const [year, month, day] = date.split('-');

    return locale === 'en'
        ? `${month}/${day}/${year}`
        : `${day}/${month}/${year}`;
}

/** "20:06" (pt-BR, 24 hours) or "8:06 PM" (en). */
export function clockTime(languageTag: string, date: Date): string {
    return new Intl.DateTimeFormat(languageTag, {
        hour: 'numeric',
        minute: '2-digit',
    }).format(date);
}

/** Single-letter weekday: "S", "T", "Q"... (pt-BR) or "M", "T", "W"... (en). */
export function weekdayInitial(languageTag: string, date: Date): string {
    return new Intl.DateTimeFormat(languageTag, { weekday: 'narrow' }).format(
        date,
    );
}

/** Long weekday with day and month: "quinta-feira, 26 de nov." (pt-BR) or "Thursday, Nov 26" (en). */
export function dayLabel(languageTag: string, date: Date): string {
    return new Intl.DateTimeFormat(languageTag, {
        weekday: 'long',
        day: 'numeric',
        month: 'short',
    }).format(date);
}

/** Plain number for display: "2.557" (pt-BR) or "2,557" (en). */
export function formatNumber(
    languageTag: string,
    value: number,
    maximumFractionDigits = 0,
): string {
    return new Intl.NumberFormat(languageTag, { maximumFractionDigits }).format(
        value,
    );
}

/** Whole cents to reais for display: "R$ 34,90" (pt-BR) or "R$ 34.90" (en). */
export function formatBRL(languageTag: string, cents: number): string {
    return new Intl.NumberFormat(languageTag, {
        style: 'currency',
        currency: 'BRL',
    }).format(cents / 100);
}

/** Full month name: "março" (pt-BR, lowercase mid-sentence) or "March". */
export function longMonthName(languageTag: string, month: number): string {
    return new Intl.DateTimeFormat(languageTag, {
        month: 'long',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(2000, month - 1, 1)));
}

/** "3 e 5" (pt-BR) or "3 and 5" (en). */
export function formatList(languageTag: string, items: string[]): string {
    return new Intl.ListFormat(languageTag, {
        style: 'long',
        type: 'conjunction',
    }).format(items);
}

/** Always the same number of decimals: "4,0" (pt-BR) or "4.0" (en). */
export function formatDecimal(
    languageTag: string,
    value: number,
    fractionDigits: number,
): string {
    return new Intl.NumberFormat(languageTag, {
        minimumFractionDigits: fractionDigits,
        maximumFractionDigits: fractionDigits,
    }).format(value);
}
