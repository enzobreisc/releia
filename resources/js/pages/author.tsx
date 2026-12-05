import { Head, Link } from '@inertiajs/react';
import { AuthorHeader } from '@/components/author/author-header';
import { AuthorSummaryStats } from '@/components/author/author-summary';
import { OtherWorksSection } from '@/components/author/other-works-section';
import { ShelfBooksSection } from '@/components/author/shelf-books-section';
import { useTranslation } from '@/hooks/use-translation';
import { useAuthorPhoto } from '@/hooks/use-author-photo';
import { index as authorsIndex } from '@/routes/authors';
import type { AuthorShelfBook, AuthorSummary } from '@/types';

type AuthorProfile = { id: number; name: string; photo_url: string | null };

export default function Author({
    author,
    summary,
    books,
}: {
    author: AuthorProfile;
    summary: AuthorSummary;
    books: AuthorShelfBook[];
}) {
    const { t } = useTranslation();
    const photoUrl = useAuthorPhoto(author);

    return (
        <>
            <Head title={author.name} />
            <Link
                href={authorsIndex.url()}
                className="self-start text-caption font-semibold text-secondary hover:text-text"
            >
                ‹ {t('Autores')}
            </Link>

            <AuthorHeader
                name={author.name}
                photoUrl={photoUrl}
                bookCount={books.length}
                pagesRead={summary.pages_read}
            />
            <AuthorSummaryStats owned={books.length} summary={summary} />
            <ShelfBooksSection books={books} />
            <OtherWorksSection authorId={author.id} name={author.name} />
        </>
    );
}
