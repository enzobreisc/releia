import { Link } from '@inertiajs/react';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { show as bookShow } from '@/routes/books';
import { index as statsIndex } from '@/routes/stats';
import type { ActivityItem } from './types';

export function ActivitySection({ activity }: { activity: ActivityItem[] }) {
    const { t, shortDate } = useTranslation();

    return (
        <section
            aria-label={t('Atividade recente')}
            className="flex flex-col gap-3.5"
        >
            <SectionTitle>{t('Atividade recente')}</SectionTitle>
            {activity.length === 0 ? (
                <p className="text-body text-muted">
                    {t('Nenhuma atividade ainda.')}
                </p>
            ) : (
                <ol className="flex flex-col">
                    {activity.map((item, index) => (
                        <li
                            key={`${item.type}-${item.date}-${index}`}
                            className="flex flex-col gap-1.5 border-b border-border py-3.5 first:pt-0 last:border-b-0"
                        >
                            <time
                                dateTime={item.date}
                                className="font-mono text-label text-muted"
                            >
                                {shortDate(item.date)}
                            </time>
                            <p className="text-body font-medium break-words text-secondary">
                                <ActivitySentence item={item} />
                            </p>
                        </li>
                    ))}
                </ol>
            )}
            <Link
                href={statsIndex.url()}
                className="self-start text-caption font-bold text-link hover:underline"
            >
                {t('Ver as estatísticas')}
            </Link>
        </section>
    );
}

function ActivitySentence({ item }: { item: ActivityItem }) {
    const { t, plural, number } = useTranslation();

    switch (item.type) {
        case 'finished':
            return (
                <>
                    {t('Terminou')}{' '}
                    <BookLink bookId={item.book_id} title={item.title} />
                    {item.rating !== null &&
                        ` · ${t('nota :rating', { rating: item.rating })}`}
                </>
            );
        case 'session':
            return (
                <>
                    {t('Leu :pages de', {
                        pages: plural(item.pages, 'página', 'páginas'),
                    })}{' '}
                    <BookLink bookId={item.book_id} title={item.title} />
                </>
            );
        case 'added':
            if (item.book_id === null || item.title === null) {
                return t('Adicionou :count livros à biblioteca', {
                    count: number(item.count),
                });
            }

            return (
                <>
                    {t('Adicionou')}{' '}
                    <BookLink bookId={item.book_id} title={item.title} />{' '}
                    {t('à biblioteca')}
                </>
            );
        case 'reread':
            return (
                <>
                    {t('Começou a reler')}{' '}
                    <BookLink bookId={item.book_id} title={item.title} />
                </>
            );
    }
}

function BookLink({ bookId, title }: { bookId: number; title: string }) {
    return (
        <Link
            href={bookShow.url(bookId)}
            className="font-extrabold text-text hover:underline"
        >
            {title}
        </Link>
    );
}
