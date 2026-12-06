import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { show as showBook } from '@/routes/books';
import type { HomeReading } from '@/types';
import { ReadingLogger } from '@/components/reading/reading-logger';

export function OtherReadingRow({ item }: { item: HomeReading }) {
    const { t, number } = useTranslation();
    const progress =
        item.pages === null
            ? t('pág. :page', { page: item.current_page })
            : t('pág. :page de :pages', {
                  page: number(item.current_page),
                  pages: number(item.pages),
              });

    return (
        <section className="flex gap-5">
            <Link
                href={showBook(item.book_id).url}
                aria-label={t('Abrir :title', { title: item.title })}
                className="shrink-0"
            >
                <BookCover
                    src={item.cover_url}
                    title={item.title}
                    author={item.authors}
                    className="w-18"
                />
            </Link>
            <div className="flex min-w-0 flex-1 flex-col gap-3">
                <div className="flex flex-col gap-1">
                    <SectionTitle>{t('Lendo também')}</SectionTitle>
                    <h2 className="font-display text-heading font-bold">
                        {item.title}
                    </h2>
                    <p className="text-caption font-medium text-muted">
                        {[
                            item.authors,
                            progress,
                            item.percent !== null && `${number(item.percent)}%`,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>
                </div>
                <ReadingLogger
                    key={item.current_page}
                    item={item}
                    variant="compact"
                />
            </div>
        </section>
    );
}
