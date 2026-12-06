import type { ComponentType } from 'react';
import type { IconProps } from '@/components/icons';
import type { TranslationKey } from '@/lib/i18n';

export type NavItem = {
    title: TranslationKey;
    href: string;
    icon: ComponentType<IconProps>;
    /** Key of the counter in `counts` (shared data). */
    count?: 'books' | 'queue' | 'shopping';
    /** Drawn in the link color, to stand out from the other tabs. */
    accent?: boolean;
    /** Other pages that light this item up, such as settings for the profile. */
    alsoActiveOn?: string[];
};

/** A titled block of the sidebar; the first one has no title. */
export type NavGroup = {
    title?: TranslationKey;
    items: NavItem[];
};
