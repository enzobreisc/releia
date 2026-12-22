import { SessionReviewPrompt } from '@/components/live-session/session-review-prompt';
import { FinishBookPrompt } from '@/components/live-session/finish-book-prompt';
import { SessionControls } from '@/components/live-session/session-controls';
import { SessionHeading } from '@/components/live-session/session-heading';
import { SessionHintBar } from '@/components/live-session/session-hint-bar';
import { SessionProgressBar } from '@/components/session-progress-bar';
import type { LiveSessionActions } from '@/hooks/use-live-session-actions';
import type { SessionProgress } from '@/hooks/use-session-progress';
import type { SessionReview } from '@/hooks/use-session-review';
import { useTranslation } from '@/hooks/use-translation';
import { formatStopwatch } from '@/lib/session';
import type { LiveSessionTimer, ReadingSummary } from '@/types';

type SessionPanelProps = {
    reading: ReadingSummary;
    timer: LiveSessionTimer;
    seconds: number;
    progress: SessionProgress;
    review: SessionReview;
    actions: LiveSessionActions;
};

export function SessionPanel({
    reading,
    timer,
    seconds,
    progress,
    review,
    actions,
}: SessionPanelProps) {
    const { t } = useTranslation();

    return (
        <section
            aria-label={t('Sessão em andamento')}
            className="flex w-full max-w-150 min-w-0 flex-1 basis-96 flex-col gap-7"
        >
            <SessionHeading
                title={reading.title}
                authors={reading.authors}
                isPaused={timer.paused}
            />

            <div
                role="timer"
                className="text-numeral leading-[0.85] font-extrabold tracking-[-0.05em] tabular-nums"
            >
                {formatStopwatch(seconds)}
            </div>

            {reading.pages !== null && (
                <SessionProgressBar
                    startPage={timer.start_page}
                    page={timer.page}
                    pages={reading.pages}
                />
            )}

            {actions.isReviewOpen && review.reason !== null ? (
                <SessionReviewPrompt
                    reason={review.reason}
                    pagesGained={progress.gained}
                    seconds={seconds}
                    review={review}
                    disabled={actions.isFinishing}
                    onConfirm={actions.confirmReview}
                    onBack={actions.closeReview}
                />
            ) : actions.isFinishPromptOpen ? (
                <FinishBookPrompt
                    title={reading.title}
                    pages={progress.gained}
                    seconds={seconds}
                    disabled={actions.isFinishing}
                    onFinishBook={() => actions.finishSession(true)}
                    onFinishSessionOnly={() => actions.finishSession()}
                    onBack={actions.closeFinishPrompt}
                />
            ) : (
                <SessionControls
                    timer={timer}
                    progress={progress}
                    actions={actions}
                />
            )}

            {timer.start_page < reading.current_page &&
                timer.page <= reading.current_page && (
                    <p className="text-caption font-semibold text-muted">
                        {t(
                            'Releitura: estas páginas já estavam registradas e não avançam o livro.',
                        )}
                    </p>
                )}

            <SessionHintBar gained={progress.gained} />
        </section>
    );
}
