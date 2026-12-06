import type { ClassValue } from 'clsx';
import { clsx } from 'clsx';
import { extendTailwindMerge } from 'tailwind-merge';

const TYPOGRAPHY_SIZES = [
    'label',
    'caption',
    'body',
    'title',
    'heading',
    'display',
    'hero',
    'numeral',
];
const CUSTOM_ROUNDED_SIZES = ['xs', 'cover', 'tile'];
const SECTION_LABEL_CLASS = 'section-label';

const twMergeWithReleiaTokens = extendTailwindMerge<typeof SECTION_LABEL_CLASS>(
    {
        extend: {
            classGroups: {
                'font-size': [{ text: TYPOGRAPHY_SIZES }],
                rounded: [{ rounded: CUSTOM_ROUNDED_SIZES }],
                [SECTION_LABEL_CLASS]: [SECTION_LABEL_CLASS],
            },
        },
    },
);

export function cn(...inputs: ClassValue[]) {
    return twMergeWithReleiaTokens(clsx(inputs));
}

export function capitalize(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}
