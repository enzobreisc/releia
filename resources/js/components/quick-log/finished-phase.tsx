import { Button } from '@/components/form';
import { StarRating } from '@/components/star-rating';
import { useBookRating } from '@/hooks/use-book-rating';
import { useTranslation } from '@/hooks/use-translation';
import { RATING_STAR_SIZE } from './constants';
import { startBook } from './session-requests';
import type { Saved } from './types';

export function FinishedPhase({
    saved,
    onClose,
}: {
    saved: Saved;
    onClose: () => void;
}) {
    const { t, plural } = useTranslation();
    const { rating, rate } = useBookRating(saved.book_id);
    const next = saved.next;

    return (
        <section
            aria-label={t('Sessão salva')}
            className="flex flex-1 flex-col items-start gap-3"
        >
            <span className="section-label text-link">{t('Terminou!')}</span>
            <span className="font-display text-heading font-extrabold">
                {saved.title}
            </span>
            <span className="text-caption text-secondary in-data-mobile:text-body">
                {saved.days !== null &&
                    `${plural(saved.days, 'dia', 'dias')} · `}
                +{t(':pages pág. hoje', { pages: saved.pages })}
            </span>
            <StarRating
                value={rating}
                size={RATING_STAR_SIZE}
                onChange={rate}
            />
            <span className="text-caption font-semibold text-muted in-data-mobile:text-body">
                {t('a data é hoje; ajuste no app se precisar')}
            </span>
            <div className="mt-auto flex w-full flex-col gap-2">
                {next && (
                    <Button
                        autoFocus
                        onClick={() => {
                            startBook(next.id);
                            onClose();
                        }}
                    >
                        {t('Começar :title, o próximo', {
                            title: next.title,
                        })}
                    </Button>
                )}
                <Button
                    variant="secondary"
                    size="lg"
                    autoFocus={!next}
                    onClick={onClose}
                >
                    {t('Fechar')}
                </Button>
            </div>
        </section>
    );
}
