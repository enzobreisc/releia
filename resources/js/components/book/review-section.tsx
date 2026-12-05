import { useState } from 'react';
import { BookSection } from '@/components/book/book-section';
import { ReviewForm } from '@/components/book/review-form';
import { Button } from '@/components/form';
import { Markdown } from '@/components/markdown';
import { useTranslation } from '@/hooks/use-translation';

export function ReviewSection({
    bookId,
    readingId,
    number,
    review,
}: {
    bookId: number;
    readingId: number | null;
    number: number;
    review: string | null;
}) {
    const { t, ordinal } = useTranslation();
    const [editing, setEditing] = useState(false);
    const label = ordinal(number, 'feminine');

    return (
        <BookSection
            id="review"
            title={t('Resenha da :ordinal leitura', { ordinal: label })}
        >
            {editing ? (
                <ReviewForm
                    key={readingId ?? 'none'}
                    bookId={bookId}
                    review={review ?? ''}
                    label={label}
                    onCancel={() => setEditing(false)}
                    onSaved={() => setEditing(false)}
                />
            ) : (
                <div className="flex flex-col items-start gap-3">
                    {review && <Markdown source={review} />}
                    <Button
                        variant="text"
                        size="sm"
                        onClick={() => setEditing(true)}
                    >
                        {review ? t('Editar resenha') : t('Escrever resenha')}
                    </Button>
                </div>
            )}
        </BookSection>
    );
}
