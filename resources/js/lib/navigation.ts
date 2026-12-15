import {
    AssistantIcon,
    AuthorsIcon,
    ClockIcon,
    HomeIcon,
    LibraryIcon,
    PlusIcon,
    ProfileIcon,
    QueueIcon,
    SettingsIcon,
    ShoppingIcon,
    StatsIcon,
    SuggestionsIcon,
    TimelineIcon,
    WrappedIcon,
} from '@/components/icons';
import { home, quickLog } from '@/routes';
import { create as addBook } from '@/routes/books';
import { index as assistantIndex } from '@/routes/assistant';
import { index as authorsIndex } from '@/routes/authors';
import { index as libraryIndex } from '@/routes/library';
import { index as queueIndex } from '@/routes/queue';
import { index as shoppingIndex } from '@/routes/shopping';
import { show as profileShow } from '@/routes/profile';
import { show as settingsShow } from '@/routes/settings';
import { index as statsIndex } from '@/routes/stats';
import { index as timelineIndex } from '@/routes/timeline';
import { show as wrappedShow } from '@/routes/wrapped';
import { index as suggestionsIndex } from '@/routes/suggestions';
import type { NavGroup, NavItem } from '@/types';

const homeItem: NavItem = { title: 'Início', href: home.url(), icon: HomeIcon };
const libraryItem: NavItem = {
    title: 'Biblioteca',
    href: libraryIndex.url(),
    icon: LibraryIcon,
    count: 'books',
};
const assistantItem: NavItem = {
    title: 'Assistente',
    href: assistantIndex.url(),
    icon: AssistantIcon,
};
const statsItem: NavItem = {
    title: 'Estatísticas',
    href: statsIndex.url(),
    icon: StatsIcon,
};
const authorsItem: NavItem = {
    title: 'Autores',
    href: authorsIndex.url(),
    icon: AuthorsIcon,
};
const timelineItem: NavItem = {
    title: 'Linha do tempo',
    href: timelineIndex.url(),
    icon: TimelineIcon,
};
const queueItem: NavItem = {
    title: 'Fila',
    href: queueIndex.url(),
    icon: QueueIcon,
    count: 'queue',
};
const suggestionsItem: NavItem = {
    title: 'Sugestões',
    href: suggestionsIndex.url(),
    icon: SuggestionsIcon,
};
const shoppingItem: NavItem = {
    title: 'Compras',
    href: shoppingIndex.url(),
    icon: ShoppingIcon,
    count: 'shopping',
};
const wrappedItem: NavItem = {
    title: 'Wrapped',
    href: wrappedShow.url(),
    icon: WrappedIcon,
};
const profileItem: NavItem = {
    title: 'Perfil',
    href: profileShow.url(),
    icon: ProfileIcon,
    alsoActiveOn: [settingsShow.url()],
};
const settingsItem: NavItem = {
    title: 'Ajustes',
    href: settingsShow.url(),
    icon: SettingsIcon,
};
const quickLogItem: NavItem = {
    title: 'Registrar',
    href: quickLog.url(),
    icon: ClockIcon,
    accent: true,
};

export const navGroups: NavGroup[] = [
    { items: [homeItem, assistantItem] },
    {
        title: 'Acervo',
        items: [libraryItem, authorsItem, timelineItem],
    },
    {
        title: 'Próximas leituras',
        items: [queueItem, suggestionsItem, shoppingItem],
    },
    {
        title: 'Seu histórico',
        items: [statsItem, wrappedItem, profileItem],
    },
];

export const addBookItem: NavItem = {
    title: 'Adicionar livro',
    href: addBook.url(),
    icon: PlusIcon,
};

export const tabBarItems: NavItem[] = [
    homeItem,
    libraryItem,
    quickLogItem,
    queueItem,
];

/** What the phone's "Mais" sheet lists, beyond the tab bar. */
export const moreMenuItems: NavItem[] = [
    assistantItem,
    suggestionsItem,
    shoppingItem,
    authorsItem,
    timelineItem,
    statsItem,
    wrappedItem,
    profileItem,
];

/** Everything "Go to" (⌘P) can find. */
export const commandItems: NavItem[] = [
    ...navGroups.flatMap((group) => group.items),
    addBookItem,
    settingsItem,
];

export function isActive(currentUrl: string, href: string): boolean {
    const path = currentUrl.split('?')[0];
    const homeHref = home.url();

    return href === homeHref ? path === homeHref : path.startsWith(href);
}

export function isNavItemActive(currentUrl: string, item: NavItem): boolean {
    return [item.href, ...(item.alsoActiveOn ?? [])].some((href) =>
        isActive(currentUrl, href),
    );
}
