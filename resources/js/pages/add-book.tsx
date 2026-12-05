import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { ConfirmPanel } from '@/components/add-book/confirm-panel';
import { SearchForm } from '@/components/add-book/search-form';
import { SearchResults } from '@/components/add-book/search-results';
import { candidateKey, emptyForm } from '@/components/add-book/book-form';
import type { BookForm } from '@/components/add-book/book-form';
import { Button } from '@/components/form';
import { PageHeader } from '@/components/page-header';
import { useAddBookEditions } from '@/hooks/use-add-book-editions';
import { useAddBookPreview } from '@/hooks/use-add-book-preview';
import { useAddBookSave } from '@/hooks/use-add-book-save';
import { useAddBookSearch } from '@/hooks/use-add-book-search';
import { useAddBookSelection } from '@/hooks/use-add-book-selection';
import { useRevealOnOpen } from '@/hooks/use-add-book-reveal';
import { useTranslation } from '@/hooks/use-translation';
import { index as libraryIndex } from '@/routes/library';
import type { Candidate, Editions, Option } from '@/types';

type AddBookProps = {
    query: string;
    publisher: string;
    results: Candidate[];
    editions: Editions | null;
    preview: Candidate | null;
    statuses: Option[];
    genres: string[];
};

export default function AddBook({
    query,
    publisher,
    results,
    editions,
    preview,
    statuses,
    genres,
}: AddBookProps) {
    const { t } = useTranslation();
    const form = useForm<BookForm>(emptyForm);
    const {
        selected,
        manualMode,
        editing,
        select,
        startManual,
        clearSelection,
        cancel,
    } = useAddBookSelection(form);
    const { openWork, openEditions, toggleEditions, closeEditions } =
        useAddBookEditions(editions?.work_key ?? null);
    const search = useAddBookSearch(
        { query, publisher },
        {
            onBeforeSearch: () => {
                clearSelection();
                closeEditions();
            },
            onPublisherMatch: openEditions,
        },
    );
    const [showMore, setShowMore] = useState(false);
    const save = useAddBookSave(form, selected, manualMode);
    const panelRef = useRevealOnOpen<HTMLFormElement>(editing);
    const firstChoice = search.isShowingResults
        ? results.find((result) => result.library_id === null)
        : undefined;

    useAddBookPreview(form, preview);

    function chooseResult(candidate: Candidate) {
        if (candidateKey(candidate) !== selected) {
            select(candidate);
        }
    }

    function manual() {
        startManual(search.term.trim());
        setShowMore(true);
    }

    return (
        <>
            <Link
                href={libraryIndex.url()}
                className="-mb-3 self-start text-caption font-semibold text-secondary hover:text-text"
            >
                <span aria-hidden="true">←</span> {t('Biblioteca')}
            </Link>
            <PageHeader
                title={t('Adicionar livro')}
                actions={
                    <Button variant="text" onClick={manual}>
                        {t('Não achou? Cadastrar à mão')}
                    </Button>
                }
            />

            <SearchForm
                search={search}
                firstChoice={firstChoice}
                onChoose={chooseResult}
            />

            <div className="flex flex-wrap items-start gap-7">
                <SearchResults
                    query={query}
                    publisher={publisher}
                    results={results}
                    editions={editions}
                    searching={search.searching}
                    selected={selected}
                    openWork={openWork}
                    onSelect={select}
                    onToggleEditions={toggleEditions}
                />
                {editing && (
                    <ConfirmPanel
                        panelRef={panelRef}
                        form={form}
                        statuses={statuses}
                        genres={genres}
                        showMore={showMore}
                        onToggleMore={() => setShowMore(!showMore)}
                        onCancel={cancel}
                        onSubmit={save}
                    />
                )}
            </div>
        </>
    );
}
