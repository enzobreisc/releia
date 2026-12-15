import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { show as showBook } from '@/routes/books';
import type { HomeReading } from '@/types';
import { ReadingLogger } from '@/components/reading/reading-logger';

export function ReadingHero({
    item,
    hasLiveSession,
}: {
    item: HomeReading;
    hasLiveSession: boolean;
}) {
    const { t, shortDate } = useTranslation();

    return (
        <section className="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-x-5 gap-y-6 xl:gap-x-9">
            <Link
                href={showBook(item.book_id).url}
                aria-label={t('Abrir :title', { title: item.title })}
                className="row-span-1 xl:row-span-2"
            >
                <BookCover
                    src={item.cover_url}
                    title={item.title}
                    author={item.authors}
                    className="w-21 shadow-hero xl:w-42"
                />
            </Link>
            <div className="flex min-w-0 flex-col gap-2.5">
                <SectionTitle>{t('lendo agora')}</SectionTitle>
                <h2 className="line-clamp-2 font-display text-display font-bold">
                    {item.title}
                </h2>
                <p className="text-body font-medium text-secondary">
                    {[
                        item.authors,
                        item.history.started_at &&
                            t('desde :date', {
                                date: shortDate(item.history.started_at),
                            }),
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                </p>
            </div>
            <div className="col-span-2 xl:col-span-1 xl:col-start-2">
                <ReadingLogger
                    key={item.current_page}
                    item={item}
                    variant="hero"
                    hasLiveSession={hasLiveSession}
                    autoFocus
                />
            </div>
        </section>
    );
}
