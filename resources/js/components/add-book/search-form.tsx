import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import { Button, Field, Input } from '@/components/form';
import type { BookSearch } from '@/hooks/use-add-book-search';
import { useTranslation } from '@/hooks/use-translation';
import type { Candidate } from '@/types';

type SearchFormProps = {
    search: BookSearch;
    firstChoice: Candidate | undefined;
    onChoose: (candidate: Candidate) => void;
};

export function SearchForm({ search, firstChoice, onChoose }: SearchFormProps) {
    const { t } = useTranslation();
    const [showPublisher, setShowPublisher] = useState(
        search.publisherFilter !== '',
    );

    function chooseOnRepeatedEnter(event: KeyboardEvent<HTMLInputElement>) {
        if (event.key !== 'Enter' || firstChoice === undefined) {
            return;
        }

        event.preventDefault();
        onChoose(firstChoice);
    }

    return (
        <form
            role="search"
            onSubmit={search.submit}
            className="flex flex-wrap items-end gap-2.5"
        >
            <Field
                label={t('ISBN ou título')}
                error={search.termError}
                className="flex-[3_1_260px]"
            >
                <Input
                    name="term"
                    autoFocus
                    type="search"
                    value={search.term}
                    onChange={(event) => search.setTerm(event.target.value)}
                    onKeyDown={chooseOnRepeatedEnter}
                    placeholder={t('Digite o título, o autor ou o ISBN')}
                />
            </Field>
            {showPublisher ? (
                <Field
                    label={t('Editora (opcional)')}
                    className="flex-[1_1_150px]"
                >
                    <Input
                        type="search"
                        value={search.publisherFilter}
                        onChange={(event) =>
                            search.setPublisherFilter(event.target.value)
                        }
                        placeholder={t('qualquer')}
                    />
                </Field>
            ) : (
                <Button variant="text" onClick={() => setShowPublisher(true)}>
                    {t('Filtrar por editora')}
                </Button>
            )}
            <Button type="submit" disabled={search.searching}>
                {search.searching ? t('Buscando…') : t('Buscar')}
            </Button>
        </form>
    );
}
