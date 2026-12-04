import { Button, IconButton } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { useStartSessionForm } from '@/hooks/use-start-session-form';
import { cn } from '@/lib/utils';
import type { ReadingSummary } from '@/types';
import { pageInputClass } from './constants';
import { MinuteGrid } from './minute-grid';
import { PlayIcon } from './play-icon';

export function IdlePhase({ book }: { book: ReadingSummary }) {
    const { t } = useTranslation();
    const session = useStartSessionForm(book);

    return (
        <form
            onSubmit={session.submit}
            className="flex flex-1 flex-col gap-3.5"
        >
            <MinuteGrid seconds={0} live={false} />
            <p className="text-caption font-medium text-muted in-data-mobile:text-body">
                {t('cada quadrado acende a cada minuto lido')}
            </p>

            <div className="mt-auto flex flex-col gap-2">
                <label className="flex flex-col gap-2 text-caption font-bold text-muted in-data-mobile:text-body">
                    {t('começo na página')}
                    <span className="flex items-center gap-2.5">
                        <IconButton
                            label={t('Página anterior')}
                            onClick={() => session.stepPage(-1)}
                            disabled={session.isAtStart}
                            className="size-12 font-display text-title in-data-mobile:size-14"
                        >
                            −
                        </IconButton>
                        <input
                            type="number"
                            inputMode="numeric"
                            min={book.current_page}
                            value={session.startPage}
                            onChange={(event) =>
                                session.setStartPage(event.target.value)
                            }
                            className={cn(
                                pageInputClass,
                                'font-display text-display text-text in-data-mobile:text-hero',
                            )}
                        />
                        <IconButton
                            label={t('Próxima página')}
                            onClick={() => session.stepPage(1)}
                            className="size-12 font-display text-title in-data-mobile:size-14"
                        >
                            +
                        </IconButton>
                    </span>
                </label>
                {session.startPageError && (
                    <p className="text-caption font-semibold text-danger in-data-mobile:text-body">
                        {session.startPageError}
                    </p>
                )}
                <Button
                    type="submit"
                    size="lg"
                    autoFocus
                    disabled={session.isProcessing}
                >
                    <PlayIcon />
                    {t('Começar a ler')}
                    <span className="text-label font-medium opacity-60 in-data-mobile:hidden">
                        ↵
                    </span>
                </Button>
            </div>
        </form>
    );
}
