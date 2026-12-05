import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { buttonClass } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { Work } from '@/hooks/use-author-works';
import { useWantToRead } from '@/hooks/use-want-to-read';
import { create as addBook } from '@/routes/books';

function chooseEditionHref(work: Work, authorName: string): string {
    return addBook.url({
        query: {
            q: `${work.title} ${authorName}`,
            ...(work.work_key && { work: work.work_key }),
        },
    });
}

export function WorkRow({
    work,
    authorName,
}: {
    work: Work;
    authorName: string;
}) {
    const { t, plural } = useTranslation();
    const { isAdding, error, add } = useWantToRead(work, authorName);
    const chooseEditionLink = (
        <Link
            href={chooseEditionHref(work, authorName)}
            className="text-caption font-semibold text-secondary hover:text-text"
        >
            {t('Escolher edição')}
        </Link>
    );

    return (
        <li className="flex flex-wrap items-center gap-x-5 gap-y-3 py-4">
            <BookCover
                src={work.cover_url}
                title={work.title}
                className="w-14"
            />
            <div className="flex min-w-0 flex-1 basis-60 flex-col gap-1">
                <span className="font-display text-title font-extrabold break-words">
                    {work.title}
                </span>
                <span className="flex flex-wrap gap-x-3 gap-y-1 text-label text-muted">
                    {work.year && (
                        <span className="font-mono tabular-nums">
                            {work.year}
                        </span>
                    )}
                    {work.edition_count && (
                        <span>
                            {plural(work.edition_count, 'edição', 'edições')}
                        </span>
                    )}
                    {work.portuguese && (
                        <span className="text-link">{t('em português')}</span>
                    )}
                    <span>{t('Fora da sua biblioteca')}</span>
                </span>
                {error !== null && (
                    <span className="text-label text-warn">{error}</span>
                )}
            </div>
            <div className="flex items-center gap-4">
                {work.isbn_13 === null ? (
                    <Link
                        href={chooseEditionHref(work, authorName)}
                        className={buttonClass({
                            variant: 'secondary',
                            size: 'sm',
                        })}
                    >
                        {t('Escolher edição')}
                    </Link>
                ) : (
                    <>
                        <button
                            type="button"
                            onClick={add}
                            disabled={isAdding}
                            className={buttonClass({
                                variant: 'secondary',
                                size: 'sm',
                            })}
                        >
                            {t('Quero ler')}
                        </button>
                        {chooseEditionLink}
                    </>
                )}
            </div>
        </li>
    );
}
