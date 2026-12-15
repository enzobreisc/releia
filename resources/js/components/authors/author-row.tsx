import { Link } from '@inertiajs/react';
import { LastReading } from '@/components/authors/last-reading';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/authors';
import type { AuthorIndexEntry } from '@/types';

const RATING_FRACTION_DIGITS = 1;

export const AUTHOR_ROW_GRID =
    'xl:grid-cols-[minmax(0,1.6fr)_minmax(4.5rem,0.6fr)_minmax(5rem,0.6fr)_minmax(0,1.4fr)] xl:gap-4';

export function AuthorRow({ author }: { author: AuthorIndexEntry }) {
    const { t, decimal, number } = useTranslation();

    return (
        <Link
            href={show.url(author.id)}
            className={`flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-border px-5 py-3 last:border-b-0 hover:bg-active max-xl:px-4 xl:grid ${AUTHOR_ROW_GRID}`}
        >
            <span className="basis-full font-display text-title font-extrabold break-words xl:basis-auto">
                {author.name}
            </span>
            <span className="text-body font-extrabold tabular-nums">
                {t(':read de :owned', {
                    read: number(author.read),
                    owned: number(author.owned),
                })}
            </span>
            <span className="flex items-baseline gap-1.5 text-body font-extrabold tabular-nums">
                <span className="text-label font-bold text-muted xl:hidden">
                    {t('Nota média')}
                </span>
                {author.average_rating === null
                    ? '—'
                    : decimal(author.average_rating, RATING_FRACTION_DIGITS)}
            </span>
            <LastReading author={author} />
        </Link>
    );
}
