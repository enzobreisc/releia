import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { flushSync } from 'react-dom';
import { Dialog, DialogCancelButton } from '@/components/dialog';
import { Markdown } from '@/components/markdown';
import {
    Button,
    Chip,
    Field,
    Input,
    Segmented,
    Select,
    Textarea,
} from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { saveStep } from '@/lib/field-problem';
import { focusField } from '@/lib/focus-field';
import { noteProblem } from '@/lib/note-problem';
import { destroy, store, update } from '@/routes/notes';
import type { NoteCard } from '@/types/notes';
import type { Option } from '@/types';

type NoteEditorProps = {
    note: NoteCard | null;
    bookId: number;
    kinds: Option[];
    onClose: () => void;
};

type NoteField = 'kind' | 'page' | 'body_md';

export function NoteEditor({ note, bookId, kinds, onClose }: NoteEditorProps) {
    const { t } = useTranslation();
    const form = useForm({
        book_id: bookId,
        kind: note?.kind ?? kinds[0]?.value ?? '',
        page: note?.page ? String(note.page) : '',
        body_md: note?.body_md ?? '',
    });
    const [tab, setTab] = useState<'edit' | 'preview'>('edit');

    function setNoteField(field: NoteField, value: string) {
        form.setData(field, value);
        form.clearErrors(field);
    }

    function save() {
        const step = saveStep(
            noteProblem({ body: form.data.body_md, page: form.data.page }),
            !form.isDirty,
        );

        if (step.kind === 'skip') {
            onClose();

            return;
        }

        if (step.kind === 'explain') {
            flushSync(() => setTab('edit'));
            form.setError(
                step.problem.field,
                t(step.problem.key, step.problem.params),
            );
            focusField(step.problem.field);

            return;
        }

        form.transform((data) => ({
            ...data,
            page: data.page === '' ? null : Number(data.page),
        }));

        const options = {
            preserveScroll: true,
            onSuccess: onClose,
        };

        if (note) {
            form.patch(update.url(note.id), options);
        } else {
            form.post(store.url(), options);
        }
    }

    // Deletes right away: the notice offers undo (text, tags and page come back).
    function remove() {
        if (note) {
            router.delete(destroy.url(note.id), {
                preserveScroll: true,
                onSuccess: onClose,
            });
        }
    }

    return (
        <Dialog
            title={note ? t('Editar nota') : t('Nova nota')}
            onClose={onClose}
            isDirty={form.isDirty}
            className="max-w-160"
            footer={
                <>
                    {note && (
                        <Button
                            variant="secondary"
                            onClick={remove}
                            className="mr-auto"
                        >
                            {t('Excluir')}
                        </Button>
                    )}
                    <DialogCancelButton />
                    <Button onClick={save} disabled={form.processing}>
                        {form.processing ? t('Salvando…') : t('Salvar')}
                    </Button>
                </>
            }
        >
            <div className="flex flex-wrap items-end gap-3">
                <Field
                    label={t('Tipo')}
                    error={form.errors.kind}
                    className="flex-[2_1_180px]"
                >
                    <Select
                        name="kind"
                        value={form.data.kind}
                        onChange={(event) =>
                            setNoteField('kind', event.target.value)
                        }
                    >
                        {kinds.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </Select>
                </Field>
                <Field
                    label={t('Página')}
                    error={form.errors.page}
                    className="flex-[1_1_100px]"
                >
                    <Input
                        name="page"
                        type="number"
                        min={1}
                        inputMode="numeric"
                        value={form.data.page}
                        onChange={(event) =>
                            setNoteField('page', event.target.value)
                        }
                    />
                </Field>
                <Segmented
                    label={t('Modo do editor')}
                    value={tab}
                    onChange={(value) =>
                        setTab(value === 'preview' ? 'preview' : 'edit')
                    }
                    options={[
                        { value: 'edit', label: t('Editar') },
                        { value: 'preview', label: t('Prévia') },
                    ]}
                />
            </div>

            {tab === 'edit' ? (
                <Field
                    label={t('Texto (Markdown). Tags: #tema')}
                    error={form.errors.body_md}
                >
                    <Textarea
                        name="body_md"
                        autoFocus
                        value={form.data.body_md}
                        onChange={(event) =>
                            setNoteField('body_md', event.target.value)
                        }
                        className="min-h-56 text-body"
                        placeholder={t(
                            'Escreva o trecho, a reflexão ou a citação…',
                        )}
                    />
                </Field>
            ) : (
                <div className="min-h-56 rounded-md bg-bg p-4 inset-ring inset-ring-border">
                    {form.data.body_md.trim() === '' ? (
                        <p className="text-body text-muted">
                            {t('Nada para mostrar ainda.')}
                        </p>
                    ) : (
                        <Markdown source={form.data.body_md} />
                    )}
                </div>
            )}

            {note && note.tags.length > 0 && (
                <div className="flex flex-wrap gap-2">
                    {note.tags.map((tag) => (
                        <Chip key={tag} tone="accent">
                            #{tag}
                        </Chip>
                    ))}
                </div>
            )}
        </Dialog>
    );
}
