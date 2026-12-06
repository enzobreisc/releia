import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { DatePicker } from '@/components/date-picker';
import { Dialog, DialogCancelButton } from '@/components/dialog';
import { Button, Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { today } from '@/lib/dates';
import { update } from '@/routes/sessions';
import type { ReadingSession } from '@/types';

const FORM_ID = 'session-edit-form';

export function SessionEditDialog({
    session,
    onClose,
}: {
    session: ReadingSession;
    onClose: () => void;
}) {
    const { t, number } = useTranslation();
    const form = useForm({
        read_on: session.read_on,
        page_to: String(session.page_to),
        minutes: session.minutes === null ? '' : String(session.minutes),
    });

    function save(event: FormEvent) {
        event.preventDefault();
        form.submit(update(session.id), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    return (
        <Dialog
            title={t('Editar sessão')}
            onClose={onClose}
            isDirty={form.isDirty}
            footer={
                <>
                    <DialogCancelButton />
                    <Button
                        type="submit"
                        form={FORM_ID}
                        disabled={form.processing}
                    >
                        {t('Salvar')}
                    </Button>
                </>
            }
        >
            <form
                id={FORM_ID}
                onSubmit={save}
                className="grid grid-cols-2 gap-3.5"
            >
                <div className="flex flex-col gap-2">
                    <span className="section-label">{t('Data')}</span>
                    <DatePicker
                        aria-label={t('Data da sessão')}
                        max={today()}
                        value={form.data.read_on}
                        onChange={(value) => form.setData('read_on', value)}
                    />
                    {form.errors.read_on && (
                        <span className="text-caption font-semibold text-danger">
                            {form.errors.read_on}
                        </span>
                    )}
                </div>
                <Field
                    label={t('Página final (começa na :page)', {
                        page: number(session.page_from),
                    })}
                    error={form.errors.page_to}
                >
                    <Input
                        type="number"
                        min={session.page_from}
                        value={form.data.page_to}
                        onChange={(event) =>
                            form.setData('page_to', event.target.value)
                        }
                    />
                </Field>
                <Field
                    label={t('Minutos')}
                    error={form.errors.minutes}
                    className="col-span-2"
                >
                    <Input
                        type="number"
                        min={1}
                        value={form.data.minutes}
                        onChange={(event) =>
                            form.setData('minutes', event.target.value)
                        }
                    />
                </Field>
            </form>
        </Dialog>
    );
}
