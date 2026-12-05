import { usePage } from '@inertiajs/react';
import {
    clockTime,
    dayLabel,
    formatBRL,
    formatDecimal,
    formatList,
    formatNumber,
    fullDate,
    longDate,
    longMonthName,
    monthNames,
    monthYear,
    ordinal,
    plural,
    pluralWord,
    shortDate,
    translate,
    translateText,
    weekdayInitial,
} from '@/lib/i18n';
import type { Replacements, TranslationKey } from '@/lib/i18n';

export function useTranslation() {
    const { locale, language_tag: languageTag } = usePage().props;

    return {
        locale,
        languageTag,
        t: (key: TranslationKey, replacements?: Replacements) =>
            translate(locale, key, replacements),
        translateText: (text: string) => translateText(locale, text),
        ordinal: (number: number, gender?: 'masculine' | 'feminine') =>
            ordinal(locale, number, gender),
        plural: (count: number, one: TranslationKey, many: TranslationKey) =>
            plural(locale, languageTag, count, one, many),
        pluralWord: (
            count: number,
            one: TranslationKey,
            many: TranslationKey,
        ) => pluralWord(locale, count, one, many),
        number: (value: number, maximumFractionDigits?: number) =>
            formatNumber(languageTag, value, maximumFractionDigits),
        decimal: (value: number, fractionDigits: number) =>
            formatDecimal(languageTag, value, fractionDigits),
        list: (items: string[]) => formatList(languageTag, items),
        shortDate: (date: string) => shortDate(locale, date),
        monthNames: monthNames(locale),
        longMonthName: (month: number) => longMonthName(languageTag, month),
        monthYear: (date: string) => monthYear(locale, date),
        fullDate: (date: string) => fullDate(locale, date),
        longDate: (date: string) => longDate(locale, date),
        clockTime: (date: Date) => clockTime(languageTag, date),
        weekdayInitial: (date: Date) => weekdayInitial(languageTag, date),
        dayLabel: (date: Date) => dayLabel(languageTag, date),
        formatBRL: (cents: number) => formatBRL(languageTag, cents),
    };
}
