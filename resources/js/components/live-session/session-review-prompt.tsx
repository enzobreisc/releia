import { cardClass } from '@/components/card';
import { Button } from '@/components/form';
import { SessionReviewFields } from '@/components/session-review-fields';
import type { SessionReview } from '@/hooks/use-session-review';
import { useTranslation } from '@/hooks/use-translation';
import type { SessionReviewReason } from '@/lib/session';

type SessionReviewPromptProps = {
    reason: SessionReviewReason;
    pagesGained: number;
    seconds: number;
    review: SessionReview;
    disabled: boolean;
    onConfirm: () => void;
    onBack: () => void;
};

export function SessionReviewPrompt({
    reason,
    pagesGained,
    seconds,
    review,
    disabled,
    onConfirm,
    onBack,
}: SessionReviewPromptProps) {
    const { t } = useTranslation();

    return (
        <div
            role="group"
            aria-label={t('Revisar sessão')}
            className={cardClass('flex flex-col gap-4 px-6 py-5.5')}
        >
            <SessionReviewFields
                reason={reason}
                pagesGained={pagesGained}
                seconds={seconds}
                minutes={review.minutes}
                pagesRead={review.pagesRead}
                onMinutesChange={review.setMinutes}
                onPagesReadChange={review.setPagesRead}
            />
            <div className="flex flex-wrap items-center gap-3">
                <Button disabled={disabled} onClick={onConfirm}>
                    {t('Salvar sessão')}
                </Button>
                <span className="flex-1" />
                <button
                    type="button"
                    onClick={onBack}
                    className="h-13 px-3 text-caption font-bold text-link hover:underline"
                >
                    {t('voltar')}
                </button>
            </div>
        </div>
    );
}
