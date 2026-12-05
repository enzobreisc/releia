import { BookSection } from '@/components/book/book-section';
import { StarRating } from '@/components/star-rating';
import { useTranslation } from '@/hooks/use-translation';

export function RatingSection({ rating }: { rating: number | null }) {
    const { t } = useTranslation();

    return (
        <BookSection id="rating" title={t('Avaliação')}>
            <div className="flex flex-wrap items-center gap-5">
                <StarRating value={rating} disabled />
                <p className="text-body font-medium text-muted">
                    {t('Avalie quando terminar.')}
                </p>
            </div>
        </BookSection>
    );
}
