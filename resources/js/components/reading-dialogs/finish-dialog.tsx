import { DatePicker } from '@/components/date-picker';
import { Dialog } from '@/components/dialog';
import { Button, ChoiceChip, Input } from '@/components/form';
import { StarRating } from '@/components/star-rating';
import { useTranslation } from '@/hooks/use-translation';
import { today } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { ReadingHistory } from '@/types';
import { FinishStats } from './finish-stats';
import { useFinishReading } from './use-finish-reading';

export function FinishDialog({
    title,
    reading,
    previous,
    onClose,
}: {
    title: string;
    reading: ReadingHistory;
    previous: ReadingHistory | null;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const {
        choice,
        setChoice,
        form,
        undated,
        minimum,
        explainedError,
        days,
        pace,
        isDirty,
        changeFinishedOn,
        save,
        skip,
    } = useFinishReading(reading, onClose);

    return (
        <Dialog
            title={`## ${t('terminou :title', { title })}`}
            onClose={onClose}
            isDirty={isDirty}
            footer={
                <>
                    <Button
                        variant="secondary"
                        onClick={skip}
                        disabled={form.processing}
                    >
                        {t('Pular')}
                    </Button>
                    <Button autoFocus onClick={save} disabled={form.processing}>
                        {form.processing ? t('Salvando…') : t('Salvar')}
                        <span className="text-label opacity-85 max-md:hidden">
                            ⌘↵
                        </span>
                    </Button>
                </>
            }
        >
            <FinishStats
                reading={reading}
                previous={previous}
                days={days}
                pace={pace}
            />

            <div className="flex flex-col gap-1.5">
                <span className="text-caption text-muted">
                    {t('Terminou em')}
                </span>
                <div className="flex flex-wrap gap-1.5">
                    <ChoiceChip
                        selected={choice === 'today'}
                        onClick={() => setChoice('today')}
                    >
                        {t('hoje')}
                    </ChoiceChip>
                    <ChoiceChip
                        selected={choice === 'yesterday'}
                        onClick={() => setChoice('yesterday')}
                    >
                        {t('ontem')}
                    </ChoiceChip>
                    <ChoiceChip
                        selected={choice === 'other'}
                        onClick={() => setChoice('other')}
                    >
                        {t('outra data…')}
                    </ChoiceChip>
                    <ChoiceChip
                        selected={undated}
                        onClick={() => setChoice('undated')}
                    >
                        {t('sem data')}
                    </ChoiceChip>
                </div>
                {choice === 'other' && (
                    <DatePicker
                        name="finished_on"
                        aria-label={t('Data de término')}
                        max={today()}
                        min={minimum}
                        value={form.data.finished_on}
                        onChange={changeFinishedOn}
                        className={cn(
                            'h-10 bg-bg',
                            explainedError && 'inset-ring-danger-line',
                        )}
                    />
                )}
                {undated && (
                    <span className="text-label text-faint">
                        {t(
                            'Fica como lido, mas não entra nas estatísticas por período nem na meta do ano.',
                        )}
                    </span>
                )}
                {(explainedError ?? form.errors.finished_on) && (
                    <span role="alert" className="text-caption text-danger">
                        {explainedError ?? form.errors.finished_on}
                    </span>
                )}
            </div>

            <div className="flex flex-col gap-1">
                <span className="text-caption text-muted">{t('Sua nota')}</span>
                <StarRating
                    value={form.data.rating || null}
                    onChange={(value) => form.setData('rating', value ?? 0)}
                />
            </div>

            <label className="flex flex-col gap-1.5 section-label">
                {t('Em uma linha (opcional)')}
                <Input
                    value={form.data.line}
                    maxLength={280}
                    onChange={(event) =>
                        form.setData('line', event.target.value)
                    }
                    placeholder={t('O que ficou do livro?')}
                    className="h-10.5 bg-bg text-body"
                />
                <span className="text-label text-faint">
                    {t(
                        'Vira o começo da resenha. A resenha completa fica na aba Resenha.',
                    )}
                </span>
            </label>
        </Dialog>
    );
}
