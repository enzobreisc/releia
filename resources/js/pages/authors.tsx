import { useMemo, useState } from 'react';
import { AuthorList } from '@/components/authors/author-list';
import { LetterIndex } from '@/components/authors/letter-index';
import { Input, Segmented } from '@/components/form';
import { PageHeader } from '@/components/page-header';
import { cardClass } from '@/components/card';
import { useTranslation } from '@/hooks/use-translation';
import { initialOf, matchesSearch, sortAuthors } from '@/lib/authors';
import type { AuthorSort } from '@/lib/authors';
import type { AuthorIndexEntry } from '@/types';

export default function Authors({
    authors,
    authors_with_read_books: authorsWithReadBooks,
}: {
    authors: AuthorIndexEntry[];
    authors_with_read_books: number;
}) {
    const { t, plural } = useTranslation();
    const [search, setSearch] = useState('');
    const [sort, setSort] = useState<AuthorSort>('read');
    const [letter, setLetter] = useState<string | null>(null);

    const letters = useMemo(
        () =>
            [
                ...new Set(authors.map((author) => initialOf(author.name))),
            ].sort(),
        [authors],
    );
    const visibleAuthors = useMemo(
        () =>
            sortAuthors(
                authors.filter(
                    (author) =>
                        matchesSearch(author.name, search) &&
                        (letter === null || initialOf(author.name) === letter),
                ),
                sort,
            ),
        [authors, search, sort, letter],
    );

    const sortOptions = [
        { value: 'read', label: t('Mais lidos') },
        { value: 'alpha', label: t('A–Z') },
        { value: 'rating', label: t('Melhor nota') },
    ];

    function chooseSort(next: AuthorSort) {
        setSort(next);

        if (next !== 'alpha') {
            setLetter(null);
        }
    }

    function pickLetter(picked: string) {
        setLetter(picked === letter ? null : picked);
    }

    return (
        <>
            <PageHeader
                title={t('Autores')}
                description={`${plural(authors.length, 'autor', 'autores')} · ${t(
                    ':count com pelo menos um livro lido',
                    { count: authorsWithReadBooks },
                )}`}
                actions={
                    <label className="flex flex-col gap-1.5 section-label sm:w-75">
                        {t('Buscar autor')}
                        <Input
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={t('Nome do autor')}
                        />
                    </label>
                }
            />

            {authors.length === 0 ? (
                <p className={cardClass('p-5 text-body text-muted')}>
                    {t(
                        'Os autores aparecem aqui conforme você adiciona livros.',
                    )}
                </p>
            ) : (
                <>
                    <div className="flex flex-col gap-3">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <Segmented
                                options={sortOptions}
                                value={sort}
                                onChange={(value) =>
                                    chooseSort(value as AuthorSort)
                                }
                            />
                            <p className="text-label text-muted">
                                {t('Capas apagadas ainda não foram lidas')}
                            </p>
                        </div>
                        {sort === 'alpha' && (
                            <div className="hidden md:block">
                                <LetterIndex
                                    letters={letters}
                                    selected={letter}
                                    onSelect={pickLetter}
                                />
                            </div>
                        )}
                    </div>

                    {visibleAuthors.length === 0 ? (
                        <p className="text-body font-semibold text-muted">
                            {t('Nenhum autor com esse nome.')}
                        </p>
                    ) : (
                        <AuthorList authors={visibleAuthors} />
                    )}
                </>
            )}
        </>
    );
}
