import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { useLogPageForm } from '@/hooks/use-log-page-form';
import { useStartTimerForm } from '@/hooks/use-start-timer-form';
import type { ReadingSummary } from '@/types';
import { PageField } from './page-field';

export function IdlePhase({ book }: { book: ReadingSummary }) {
    const { t, number } = useTranslation();
    const logPage = useLogPageForm(book);
    const timerStart = useStartTimerForm(book);

    return (
        <form
            onSubmit={logPage.submit}
            noValidate
            className="flex flex-1 flex-col gap-3.5"
        >
            <PageField
                label={t('Estou na pág.')}
                name="page_to"
                value={logPage.pageInput}
                pages={book.pages}
                gainLabel={t('+:count pág. desde o último registro', {
                    count: number(logPage.gained),
                })}
                error={logPage.pageError}
                onChange={logPage.setPageInput}
            />

            <div className="mt-auto flex flex-col items-stretch gap-2">
                <Button type="submit" size="lg" disabled={logPage.isProcessing}>
                    {t('Salvar')}
                    <span className="text-label font-medium opacity-60 in-data-mobile:hidden max-md:hidden">
                        ↵
                    </span>
                </Button>
                <Button
                    variant="text"
                    onClick={timerStart.startTimer}
                    disabled={timerStart.isStarting}
                    className="self-center"
                >
                    {t('Ler com cronômetro')}
                </Button>
                {timerStart.timerError && (
                    <p className="text-center text-caption font-semibold text-danger in-data-mobile:text-body">
                        {timerStart.timerError}
                    </p>
                )}
            </div>
        </form>
    );
}
