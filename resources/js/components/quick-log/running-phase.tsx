import { BookCover } from '@/components/book-cover';
import { Button } from '@/components/form';
import { useElapsed } from '@/hooks/use-elapsed';
import { useTranslation } from '@/hooks/use-translation';
import { formatStopwatch } from '@/lib/session';
import { cn } from '@/lib/utils';
import type { ReadingSummary } from '@/types';
import { MINUTE_SQUARES, SECONDS_PER_MINUTE } from './constants';
import { DiscardButton } from './discard-button';
import { MinuteGrid } from './minute-grid';
import { toggleTimer } from './session-requests';
import type { Timer } from './types';

export function RunningPhase({
    timer,
    book,
    onStop,
}: {
    timer: Timer;
    book: ReadingSummary;
    onStop: () => void;
}) {
    const { t, number } = useTranslation();
    const seconds = useElapsed(timer);
    const minutes = Math.floor(seconds / SECONDS_PER_MINUTE);
    const remaining = MINUTE_SQUARES - minutes;

    function legend(): string {
        if (minutes === 0) {
            return t('Cada quadrado é um minuto lido. Meta: :total minutos.', {
                total: MINUTE_SQUARES,
            });
        }

        if (remaining <= 0) {
            return t(
                'Cada quadrado é um minuto lido. Você já passou de :total min.',
                { total: MINUTE_SQUARES },
            );
        }

        if (remaining === 1) {
            return t(
                'Cada quadrado é um minuto lido. Falta 1 para :total min.',
                {
                    total: MINUTE_SQUARES,
                },
            );
        }

        return t(
            'Cada quadrado é um minuto lido. Faltam :count para :total min.',
            { count: remaining, total: MINUTE_SQUARES },
        );
    }

    return (
        <section
            aria-label={t('Sessão em andamento')}
            className="flex flex-1 flex-col gap-3.5"
        >
            <div className="flex items-center gap-3.5">
                <BookCover
                    src={book.cover_url}
                    title={book.title}
                    className="w-12 in-data-mobile:w-16"
                />
                <div className="flex min-w-0 flex-col gap-1">
                    <span className="truncate font-display text-heading font-bold">
                        {book.title}
                    </span>
                    <span className="text-caption text-muted in-data-mobile:text-body">
                        {t('começou na pág. :page', {
                            page: number(timer.start_page),
                        })}
                    </span>
                </div>
            </div>

            <div className="flex flex-col gap-1">
                {timer.paused && (
                    <span className="section-label text-warn">
                        {t('pausado')}
                    </span>
                )}
                <div
                    role="timer"
                    className={cn(
                        'font-display text-hero font-extrabold tabular-nums in-data-mobile:text-numeral',
                        timer.paused && 'text-warn',
                    )}
                >
                    {formatStopwatch(seconds)}
                </div>
            </div>

            <MinuteGrid seconds={seconds} live={!timer.paused} />
            <p className="text-caption font-medium text-muted in-data-mobile:text-body">
                {legend()}
            </p>

            <div className="mt-auto flex flex-col gap-2">
                <Button size="lg" onClick={onStop} className="w-full">
                    {t('Terminar sessão')}
                </Button>
                <Button
                    variant="secondary"
                    size="lg"
                    onClick={() => toggleTimer(timer.paused)}
                    className="w-full"
                >
                    {timer.paused ? t('Continuar') : t('Pausar')}
                </Button>
                <div className="flex justify-center">
                    <DiscardButton label={t('Descartar sessão')} />
                </div>
            </div>
        </section>
    );
}
