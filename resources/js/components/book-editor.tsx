import { useState } from 'react';
import { Dialog, DialogCancelButton } from '@/components/dialog';
import { Button, Field, Textarea } from '@/components/form';
import { useObjectUrl } from '@/hooks/use-object-url';
import { useTranslation } from '@/hooks/use-translation';
import type { BookDetail, Candidate } from '@/types';
import { AuthorsField } from './book-editor/authors-field';
import { CoverPanel } from './book-editor/cover-panel';
import { IsbnField } from './book-editor/isbn-field';
import { LookupSuggestions } from './book-editor/lookup-suggestions';
import { PagesGenreFields } from './book-editor/pages-genre-fields';
import { PublisherYearFields } from './book-editor/publisher-year-fields';
import { SeriesFields } from './book-editor/series-fields';
import { TitleSection } from './book-editor/title-section';
import { useBookEditorForm } from './book-editor/use-book-editor-form';
import { useLookupSuggestions } from './book-editor/use-lookup-suggestions';

/** Fixes what came wrong from the registration. */
export function BookEditor({
    book,
    genres,
    lookup,
    onClose,
    onRemove,
    onShowSessions,
}: {
    book: BookDetail;
    genres: string[];
    lookup: Candidate | null | undefined;
    onClose: () => void;
    onRemove: () => void;
    onShowSessions: () => void;
}) {
    const { t } = useTranslation();
    const { form, changed, save } = useBookEditorForm(book, onClose);
    const suggestions = useLookupSuggestions(form, lookup);
    const [coverOpen, setCoverOpen] = useState(false);

    const coverFileUrl = useObjectUrl(form.data.cover_file);
    const preview = coverFileUrl ?? (form.data.cover_url || book.cover_url);

    return (
        <Dialog
            title={t('Editar dados do livro')}
            onClose={onClose}
            isDirty={changed > 0}
            scrollable
            footer={
                <>
                    <Button
                        variant="text"
                        onClick={onRemove}
                        className="mr-auto text-danger hover:text-danger"
                    >
                        {t('Excluir livro')}
                    </Button>
                    <DialogCancelButton />
                    <Button onClick={save} disabled={form.processing}>
                        {form.processing ? t('Salvando…') : t('Salvar')}
                    </Button>
                </>
            }
        >
            <p className="text-caption text-muted">
                {[book.title, book.authors].filter(Boolean).join(' · ')}
            </p>
            <LookupSuggestions
                lookup={lookup}
                diffs={suggestions.diffs}
                picked={suggestions.picked}
                searching={suggestions.searching}
                dismissed={suggestions.dismissedLookup}
                onPick={suggestions.pick}
                onApply={suggestions.applyDiffs}
            />

            <TitleSection
                form={form}
                preview={preview}
                coverOpen={coverOpen}
                onToggleCover={() => setCoverOpen(!coverOpen)}
            />

            {coverOpen && <CoverPanel form={form} />}

            <AuthorsField form={form} />

            <PagesGenreFields
                form={form}
                genres={genres}
                onShowSessions={onShowSessions}
            />

            <PublisherYearFields form={form} />

            <SeriesFields form={form} />

            <IsbnField
                form={form}
                searching={suggestions.searching}
                onRefresh={suggestions.refresh}
            />

            <Field label={t('Sinopse')} error={form.errors.description}>
                <Textarea
                    value={form.data.description}
                    onChange={(event) =>
                        form.setData('description', event.target.value)
                    }
                    className="min-h-22"
                />
            </Field>
        </Dialog>
    );
}
