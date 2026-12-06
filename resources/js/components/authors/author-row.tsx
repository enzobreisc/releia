import { Link } from '@inertiajs/react';
import { AuthorCovers } from '@/components/authors/author-covers';
import { LastReading } from '@/components/authors/last-reading';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/authors';
import type { AuthorIndexEntry } from '@/types';

const RATING_FRACTION_DIGITS = 1;

export const AUTHOR_ROW_GRID =
    'md:grid-cols-[minmax(0,1.6fr)_minmax(0,1.1fr)_minmax(4.5rem,0.6fr)_minmax(5rem,0.6fr)_minmax(0,1.4fr)] md:gap-4';

export function AuthorRow({ author }: { author: AuthorIndexEntry }) {
    const { t, decimal, number } = useTranslation();

    return (
        <Link
            href={show.url(author.id)}
            className={`flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-border px-5 py-4 last:border-b-0 hover:bg-active max-md:px-4 md:grid ${AUTHOR_ROW_GRID}`}
        >
            <span className="basis-full font-display text-title font-extrabold break-words md:basis-auto">
                {author.name}
            </span>
            <AuthorCovers books={author.books} owned={author.owned} />
            <span className="text-body font-extrabold tabular-nums">
                {t(':read de :owned', {
                    read: number(author.read),
                    owned: number(author.owned),
                })}
            </span>
            <span className="flex items-baseline gap-1.5 text-body font-extrabold tabular-nums">
                <span className="text-label font-bold text-muted md:hidden">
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
