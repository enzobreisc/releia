import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Dialog, DialogCancelButton } from '@/components/dialog';
import { Button, Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { saveStep, type FieldProblem } from '@/lib/field-problem';
import { focusField } from '@/lib/focus-field';
import { NAME_MAX_LENGTH } from '@/lib/input-limits';
import { store, update } from '@/routes/bookshelves';

const SHELF_NAME_FORM_ID = 'shelf-name-form';

export function ShelfNameDialog({
    shelf,
    onClose,
}: {
    /** The shelf being renamed; null creates a new one. */
    shelf: { id: number; name: string } | null;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const form = useForm({ name: shelf?.name ?? '' });

    function setName(value: string) {
        form.setData('name', value);
        form.clearErrors('name');
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        const nameProblem: FieldProblem<'name'> | null =
            form.data.name.trim() === ''
                ? { field: 'name', key: 'Informe o nome da prateleira.' }
                : null;
        const step = saveStep(nameProblem, !form.isDirty);

        if (step.kind === 'skip') {
            onClose();

            return;
        }

        if (step.kind === 'explain') {
            form.setError(
                step.problem.field,
                t(step.problem.key, step.problem.params),
            );
            focusField(step.problem.field);

            return;
        }

        const options = { preserveScroll: true, onSuccess: onClose };

        if (shelf === null) {
            form.post(store.url(), options);
        } else {
            form.patch(update.url(shelf.id), options);
        }
    }

    return (
        <Dialog
            title={
                shelf === null ? t('Nova prateleira') : t('Renomear prateleira')
            }
            onClose={onClose}
            isDirty={form.isDirty}
            footer={
                <>
                    <DialogCancelButton />
                    <Button
                        type="submit"
                        form={SHELF_NAME_FORM_ID}
                        disabled={form.processing}
                    >
                        {t('Salvar')}
                    </Button>
                </>
            }
        >
            <form
                id={SHELF_NAME_FORM_ID}
                onSubmit={submit}
                noValidate
                className="flex flex-col gap-4"
            >
                <Field label={t('Nome')} error={form.errors.name}>
                    <Input
                        name="name"
                        autoFocus
                        maxLength={NAME_MAX_LENGTH}
                        value={form.data.name}
                        onChange={(event) => setName(event.target.value)}
                    />
                </Field>
            </form>
        </Dialog>
    );
}
