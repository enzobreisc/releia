import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { BookEditor } from '@/components/book-editor';
import { BookNotes } from '@/components/book-notes';
import { BookDialogs } from '@/components/book/book-dialogs';
import { BookHeader } from '@/components/book/book-header';
import { BookSection } from '@/components/book/book-section';
import { BookTopBar } from '@/components/book/book-top-bar';
import { BookDetails } from '@/components/book/book-details';
import { FIRST_READING_NUMBER } from '@/components/book/constants';
import { Description } from '@/components/book/description';
import { RatingSection } from '@/components/book/rating-section';
import { ReadingsSection } from '@/components/book/readings-section';
import { ReviewSection } from '@/components/book/review-section';
import { SessionsSection } from '@/components/book/sessions-section';
import type { Removal } from '@/components/reading-dialogs';
import type { Status } from '@/components/status';
import { useBookDialogs } from '@/hooks/use-book-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { createReadingActions } from '@/lib/reading-actions';
import type {
    BookDetail,
    Candidate,
    Option,
    ReadingHistory,
    ReadingProgress,
    ReadingSession,
} from '@/types';
import type { NoteCard } from '@/types/notes';

type BookProps = {
    book: BookDetail;
    slug: string;
    progress: ReadingProgress | null;
    sessions: ReadingSession[];
    readings: ReadingHistory[];
    notes: NoteCard[];
    note_kinds: Option[];
    queue_position: number | null;
    removal: Removal;
    genres: string[];
    lookup?: Candidate | null;
};

export default function Book({
    book,
    progress,
    sessions,
    readings,
    notes,
    note_kinds,
    queue_position,
    removal,
    genres,
    lookup,
}: BookProps) {
    const { t } = useTranslation();
    const status = (book.reading?.status ?? 'want_to_read') as Status;
    const current = readings.at(-1) ?? null;
    const previous =
        readings
            .slice(0, -1)
            .filter((item) => item.status === 'read')
            .at(-1) ?? null;
    const number = current?.number ?? FIRST_READING_NUMBER;
    const canMoveToShopping =
        status === 'want_to_read' &&
        readings.length <= 1 &&
        sessions.length === 0 &&
        notes.length === 0;
    const showsSessions =
        status === 'reading' ||
        (status === 'want_to_read' && sessions.length > 0);
    const showsRating = status === 'reading' || status === 'want_to_read';
    const showsReadings =
        status === 'read' || status === 'abandoned' || readings.length > 1;
    const [expandedReadingId, setExpandedReadingId] = useState<number | null>(
        null,
    );
    const {
        dialog,
        openDialog,
        closeDialog,
        isEditing,
        startEditing,
        stopEditing,
    } = useBookDialogs();
    const actions = createReadingActions(book.id, status, openDialog);

    function openDates(reading: ReadingHistory) {
        openDialog({ kind: 'dates', reading });
    }

    function editCurrentDates() {
        if (current) {
            openDates(current);
        }
    }

    function removeAfterEditing() {
        stopEditing();
        openDialog({ kind: 'remove' });
    }

    function showSessionsAfterEditing() {
        stopEditing();

        if (showsSessions) {
            scrollToSection('sessions');

            return;
        }

        if (current && showsReadings) {
            setExpandedReadingId(current.id);
            scrollToSection('readings');
        }
    }

    return (
        <div className="flex max-w-270 flex-col gap-12">
            <Head title={book.title} />
            <BookTopBar title={book.title} status={status} current={current} />

            <BookHeader
                book={book}
                status={status}
                progress={progress}
                current={current}
                previous={previous}
                queuePosition={queue_position}
                canMoveToShopping={canMoveToShopping}
                actions={actions}
                onOpenDialog={openDialog}
                onEdit={startEditing}
                onEditDates={editCurrentDates}
            />

            {book.description && <Description text={book.description} />}

            {showsSessions && (
                <SessionsSection
                    sessions={sessions}
                    emptyText={
                        number > 1
                            ? t(
                                  'Nenhuma sessão nesta leitura. Registre a página em que você parou.',
                              )
                            : undefined
                    }
                />
            )}

            {showsRating && (
                <RatingSection rating={book.reading?.rating ?? null} />
            )}

            <ReviewSection
                bookId={book.id}
                readingId={current?.id ?? null}
                number={number}
                review={book.reading?.review ?? null}
            />

            <BookSection id="notes" title={t('Notas')}>
                <BookNotes bookId={book.id} notes={notes} kinds={note_kinds} />
            </BookSection>

            {showsReadings && (
                <ReadingsSection
                    readings={readings}
                    pages={book.pages}
                    expandedId={expandedReadingId}
                    onExpand={setExpandedReadingId}
                    onEditDates={openDates}
                    onDelete={(reading) =>
                        openDialog({ kind: 'deleteReading', reading })
                    }
                />
            )}

            <BookDetails book={book} onEdit={startEditing} />

            <BookDialogs
                book={book}
                dialog={dialog}
                current={current}
                previous={previous}
                queuePosition={queue_position}
                removal={removal}
                onOpenDialog={openDialog}
                onClose={closeDialog}
            />

            {isEditing && (
                <BookEditor
                    book={book}
                    genres={genres}
                    lookup={lookup}
                    onClose={stopEditing}
                    onRemove={removeAfterEditing}
                    onShowSessions={showSessionsAfterEditing}
                />
            )}
        </div>
    );
}

function scrollToSection(id: string) {
    document.getElementById(id)?.scrollIntoView({ block: 'start' });
}
