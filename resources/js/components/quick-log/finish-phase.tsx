import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { useFinishSessionForm } from '@/hooks/use-finish-session-form';
import type { ReadingSummary } from '@/types';
import { SessionReviewFields } from '@/components/session-review-fields';
import { DiscardButton } from './discard-button';
import { PageField } from './page-field';
import { resumeTimer } from './session-requests';
import type { Timer } from './types';

export function FinishPhase({
    timer,
    book,
    onSaved,
    onCancel,
}: {
    timer: Timer;
    book: ReadingSummary;
    onSaved: () => void;
    onCancel: () => void;
}) {
    const { t, number } = useTranslation();
    const session = useFinishSessionForm(timer, onSaved);

    function resumeReading() {
        resumeTimer();
        onCancel();
    }

    return (
        <form
            onSubmit={session.submit}
            noValidate
            className="flex flex-1 flex-col gap-3.5"
        >
            <PageField
                label={t('Parei na pág.')}
                name="page_to"
                value={session.pageInput}
                pages={book.pages}
                gainLabel={t('+:count pág. nesta sessão', {
                    count: number(session.gained),
                })}
                error={session.pageError}
                onChange={session.setPageInput}
            />

            {session.reason !== null && (
                <SessionReviewFields
                    reason={session.reason}
                    pagesGained={session.gained}
                    seconds={timer.elapsed}
                    minutes={session.minutes}
                    pagesRead={session.pagesRead}
                    onMinutesChange={session.setMinutes}
                    onPagesReadChange={session.setPagesRead}
                />
            )}

            <div className="mt-auto flex flex-col gap-2">
                <Button type="submit" size="lg" disabled={session.isProcessing}>
                    {session.isProcessing ? t('Salvando…') : t('Salvar')}
                    <span className="text-label font-medium opacity-60 in-data-mobile:hidden max-md:hidden">
                        ↵
                    </span>
                </Button>
                <div className="flex justify-between">
                    <button
                        type="button"
                        onClick={resumeReading}
                        className="h-9 text-caption font-bold text-link hover:underline in-data-mobile:h-11 in-data-mobile:text-body"
                    >
                        {t('voltar a ler')}
                    </button>
                    <DiscardButton label={t('Descartar sessão')} />
                </div>
            </div>
        </form>
    );
}
