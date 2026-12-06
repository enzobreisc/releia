import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { BookCover } from '@/components/book-cover';
import { cardClass } from '@/components/card';
import { buttonClass } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/books';
import type { Candidate } from '@/types';

type ResultRowProps = {
    result: Candidate;
    selected: boolean;
    onSelect: () => void;
    editionsOpen: boolean;
    onToggleEditions?: () => void;
    children?: ReactNode;
};

export function ResultRow({
    result,
    selected,
    onSelect,
    editionsOpen,
    onToggleEditions,
    children,
}: ResultRowProps) {
    const { t, plural } = useTranslation();
    const author = result.authors.join(', ') || t('Autor desconhecido');
    const edition = [
        result.publisher,
        result.published_year,
        result.pages && t(':pages págs.', { pages: result.pages }),
    ]
        .filter(Boolean)
        .join(' · ');

    return (
        <article
            className={cardClass(
                selected ? 'bg-active inset-ring-primary' : undefined,
            )}
        >
            <div className="flex items-center gap-4 px-4 py-3.5 max-md:flex-wrap">
                <BookCover
                    src={result.cover_url}
                    title={result.title}
                    author={result.authors.join(', ')}
                    className="w-12"
                />
                <div className="flex min-w-0 flex-1 flex-col gap-0.75">
                    <span className="line-clamp-2 text-body font-extrabold">
                        {result.title}
                    </span>
                    <span className="line-clamp-1 text-caption font-medium text-muted">
                        {author}
                    </span>
                    {result.library_id !== null && (
                        <span className="text-label text-link">
                            {t('já na biblioteca')}
                        </span>
                    )}
                </div>
                <span className="text-caption text-muted max-md:order-last">
                    {edition}
                </span>
                <div className="flex gap-2 max-md:w-full max-md:justify-end">
                    {onToggleEditions && (
                        <button
                            type="button"
                            onClick={onToggleEditions}
                            aria-expanded={editionsOpen}
                            className={buttonClass({
                                variant: 'secondary',
                                size: 'sm',
                            })}
                        >
                            {editionsOpen ? '−' : '+'}{' '}
                            {plural(
                                result.edition_count ?? 0,
                                'edição',
                                'edições',
                            )}
                        </button>
                    )}
                    {result.library_id ? (
                        <Link
                            href={show.url(result.library_id)}
                            className={buttonClass({
                                variant: 'secondary',
                                size: 'sm',
                            })}
                        >
                            {t('Abrir')}
                        </Link>
                    ) : (
                        <button
                            type="button"
                            onClick={onSelect}
                            aria-pressed={selected}
                            className={buttonClass({
                                variant: 'secondary',
                                size: 'sm',
                            })}
                        >
                            {selected ? t('Escolhido') : t('Escolher')}
                        </button>
                    )}
                </div>
            </div>
            {children}
        </article>
    );
}
