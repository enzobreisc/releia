import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { BookPanel } from '@/components/book/panel/book-panel';
import { FIRST_READING_NUMBER } from '@/components/book/constants';
import { ReadStats } from '@/components/book/read-stats';
import { StatusActions } from '@/components/book/status-actions';
import { Chip } from '@/components/form';
import { DisplayTitle } from '@/components/page-header';
import { StarRating } from '@/components/star-rating';
import type { Status } from '@/components/status';
import type { DialogState } from '@/hooks/use-book-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import type { ReadingActions } from '@/lib/reading-actions';
import { cn } from '@/lib/utils';
import { show as authorShow } from '@/routes/authors';
import type { BookDetail, ReadingHistory, ReadingProgress } from '@/types';

export function BookHeader({
    book,
    status,
    progress,
    current,
    previous,
    queuePosition,
    canMoveToShopping,
    actions,
    onOpenDialog,
    onEdit,
    onEditDates,
}: {
    book: BookDetail;
    status: Status;
    progress: ReadingProgress | null;
    current: ReadingHistory | null;
    previous: ReadingHistory | null;
    queuePosition: number | null;
    canMoveToShopping: boolean;
    actions: ReadingActions;
    onOpenDialog: (dialog: DialogState) => void;
    onEdit: () => void;
    onEditDates: () => void;
}) {
    const { t, monthYear, ordinal, number: formatNumber } = useTranslation();
    const number = current?.number ?? FIRST_READING_NUMBER;
    // A planned book's panel is a short card, so its actions column can take the width the queue button needs.
    const isPlanned = status === 'want_to_read';
    const finished = status === 'read' ? current : null;

    return (
        <header className="flex flex-wrap items-start gap-12">
            <BookCover
                src={book.cover_url}
                title={book.title}
                author={book.authors}
                className="w-48 shadow-hero"
            />
            <div
                className={cn(
                    'flex min-w-0 flex-col gap-4.5',
                    isPlanned ? 'flex-[1_1_500px]' : 'flex-[1_1_320px]',
                )}
            >
                {number > 1 && previous && (
                    <Chip tone="neutral" className="self-start">
                        <span>↻</span>
                        {t(':ordinal leitura · a :previous foi em :date', {
                            ordinal: ordinal(number, 'feminine'),
                            previous: ordinal(previous.number, 'feminine'),
                            date: previous.finished_at
                                ? monthYear(previous.finished_at)
                                : '—',
                        })}
                        {previous.rating
                            ? `, ★${formatNumber(previous.rating)}`
                            : ''}
                    </Chip>
                )}
                <div className="flex flex-col gap-2.5">
                    <div className="flex flex-wrap items-center gap-x-5 gap-y-2">
                        <DisplayTitle>{book.title}</DisplayTitle>
                        {finished && (
                            <StarRating
                                value={finished.rating}
                                onChange={actions.rate}
                                size={22}
                            />
                        )}
                    </div>
                    {book.subtitle && (
                        <p className="font-display text-title font-medium text-muted">
                            {book.subtitle}
                        </p>
                    )}
                    <p className="font-display text-title font-semibold text-secondary">
                        {book.author_links.length === 0
                            ? t('Autor desconhecido')
                            : book.author_links.map((author, index) => (
                                  <span key={author.id}>
                                      {index > 0 && ', '}
                                      <Link
                                          href={authorShow.url(author.id)}
                                          className="hover:text-link hover:underline"
                                      >
                                          {author.name}
                                      </Link>
                                  </span>
                              ))}
                    </p>
                </div>

                <StatusActions
                    book={book}
                    status={status}
                    current={current}
                    queuePosition={queuePosition}
                    canMoveToShopping={canMoveToShopping}
                    actions={actions}
                    onOpenDialog={onOpenDialog}
                    onEdit={onEdit}
                />

                {finished && (
                    <ReadStats
                        reading={finished}
                        pages={book.pages}
                        onEditDates={onEditDates}
                    />
                )}
            </div>
            {!finished && (
                <div
                    className={cn(
                        'flex min-w-0 flex-col',
                        isPlanned ? 'flex-[1_1_240px]' : 'flex-[1_1_360px]',
                    )}
                >
                    <BookPanel
                        book={book}
                        status={status}
                        progress={progress}
                        current={current}
                        previous={previous}
                        number={number}
                        queuePosition={queuePosition}
                        onRate={actions.rate}
                        onEditDates={onEditDates}
                    />
                </div>
            )}
        </header>
    );
}
