import { DatePicker } from '@/components/date-picker';
import { Dialog, DialogCancelButton } from '@/components/dialog';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { today } from '@/lib/dates';
import { cn } from '@/lib/utils';
import type { ReadingHistory } from '@/types';
import { daysBetween } from './days-between';
import { EarlySessionsNotice } from './early-sessions-notice';
import { useReadingDates } from './use-reading-dates';

const DATES_FORM_ID = 'reading-dates-form';

/** Sessions outside the period do not block: the notice offers the fix. */
export function DatesDialog({
    reading,
    onClose,
}: {
    reading: ReadingHistory;
    onClose: () => void;
}) {
    const { t, plural, ordinal } = useTranslation();
    const {
        form,
        closed,
        canBeUndated,
        start,
        end,
        undated,
        error,
        explainedError,
        earlySessions,
        changeStart,
        changeEnd,
        changeUndated,
        save,
    } = useReadingDates(reading, onClose);

    return (
        <Dialog
            title={t('datas da :ordinal leitura', {
                ordinal: ordinal(reading.number, 'feminine'),
            })}
            onClose={onClose}
            isDirty={form.isDirty}
            footer={
                <>
                    <DialogCancelButton />
                    <Button
                        type="submit"
                        form={DATES_FORM_ID}
                        autoFocus
                        disabled={form.processing}
                    >
                        {t('Salvar')}
                    </Button>
                </>
            }
        >
            <form
                id={DATES_FORM_ID}
                onSubmit={save}
                noValidate
                className="flex flex-col gap-3.5"
            >
                <div className="grid grid-cols-2 gap-3">
                    <div className="flex flex-col gap-2">
                        <span className="section-label">{t('Começou em')}</span>
                        <DatePicker
                            name="started_at"
                            aria-label={t('Data de início')}
                            max={today()}
                            clearable={undated}
                            value={start}
                            onChange={changeStart}
                            className={cn(
                                'h-10.5 bg-bg text-body',
                                earlySessions.length > 0 && 'inset-ring-warn',
                            )}
                        />
                    </div>
                    <div className="flex flex-col gap-2">
                        <span className="section-label">
                            {t('Terminou em')}
                        </span>
                        <DatePicker
                            name="finished_at"
                            aria-label={t('Data de término')}
                            max={today()}
                            disabled={!closed || undated}
                            value={closed && !undated ? end : ''}
                            onChange={changeEnd}
                            className={cn(
                                'h-10.5 bg-bg text-body',
                                closed &&
                                    explainedError &&
                                    'inset-ring-danger-line',
                            )}
                        />
                    </div>
                </div>

                {canBeUndated && (
                    <label className="flex items-center gap-2 text-caption text-muted">
                        <input
                            type="checkbox"
                            checked={undated}
                            onChange={(event) =>
                                changeUndated(event.target.checked)
                            }
                            className="accent-primary"
                        />
                        {t('Sem data de término (lido há muito tempo)')}
                    </label>
                )}

                {earlySessions.length > 0 && reading.first_session_on && (
                    <EarlySessionsNotice
                        sessionsCount={earlySessions.length}
                        start={start}
                        firstSessionOn={reading.first_session_on}
                        onUseFirstSession={() =>
                            changeStart(reading.first_session_on!)
                        }
                    />
                )}

                {(explainedError ??
                    form.errors.started_at ??
                    form.errors.finished_at) && (
                    <span role="alert" className="text-caption text-danger">
                        {explainedError ??
                            form.errors.started_at ??
                            form.errors.finished_at}
                    </span>
                )}

                {!error && earlySessions.length === 0 && closed && (
                    <span className="text-caption text-muted">
                        {t(':days · :sessions dentro do período', {
                            days: plural(
                                daysBetween(start, end),
                                'dia',
                                'dias',
                            ),
                            sessions: plural(
                                reading.sessions_count,
                                'sessão',
                                'sessões',
                            ),
                        })}
                    </span>
                )}
            </form>
        </Dialog>
    );
}
