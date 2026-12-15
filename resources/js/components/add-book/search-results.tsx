import { ResultList } from '@/components/add-book/result-list';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import type { Candidate, Editions } from '@/types';

type SearchResultsProps = {
    query: string;
    publisher: string;
    results: Candidate[];
    editions: Editions | null;
    searching: boolean;
    selected: string | null;
    openWork: string | null;
    onSelect: (candidate: Candidate) => void;
    onToggleEditions: (workKey: string) => void;
};

export function SearchResults({
    query,
    publisher,
    results,
    editions,
    searching,
    selected,
    openWork,
    onSelect,
    onToggleEditions,
}: SearchResultsProps) {
    const { t, number } = useTranslation();

    if (query === '') {
        return (
            <p className="text-caption text-muted">
                {t('Dica: o ISBN, na contracapa, acha a edição exata.')}
            </p>
        );
    }

    const count = results.length;
    const heading = searching
        ? t('buscando…')
        : t(
              count === 1
                  ? ':count resultado para “:term”'
                  : ':count resultados para “:term”',
              { count: number(count), term: query },
          );

    return (
        <section
            aria-label={t('Resultados')}
            className="flex min-w-0 flex-[3_1_480px] flex-col gap-4.5"
        >
            <SectionTitle>{heading}</SectionTitle>
            {results.length > 0 && (
                <ResultList
                    results={results}
                    publisher={publisher}
                    editions={editions}
                    selected={selected}
                    openWork={openWork}
                    onSelect={onSelect}
                    onToggleEditions={onToggleEditions}
                />
            )}
            {!searching && results.length === 0 && (
                <p className="text-body text-muted">
                    {t('Nada encontrado na Open Library nem no Google Books.')}
                </p>
            )}
        </section>
    );
}
