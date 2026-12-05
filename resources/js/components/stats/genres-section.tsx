import { GenreBreakdown } from '@/components/stats/genre-breakdown';
import { StatsSection } from '@/components/stats/stats-section';
import { useGenresAuthorsSummary } from '@/hooks/use-genres-authors-summary';
import { useTranslation } from '@/hooks/use-translation';
import type { AuthorsSummary, Indicators, NamedCount } from '@/types';

export function GenresSection({
    indicators,
    genres,
    authors,
}: {
    indicators: Indicators;
    genres: NamedCount[];
    authors: AuthorsSummary;
}) {
    const { t, number } = useTranslation();
    const { genresLine, authorsLine } = useGenresAuthorsSummary(
        genres,
        authors,
        indicators.books_read,
    );
    const isEmpty = genres.length === 0;

    return (
        <StatsSection
            label={t('Gêneros e autores')}
            value={number(genres.length)}
            chart={isEmpty ? undefined : <GenreBreakdown genres={genres} />}
        >
            {isEmpty ? (
                <p>{t('Nada concluído neste período.')}</p>
            ) : (
                <>
                    <p>{genresLine}</p>
                    <p>{authorsLine}</p>
                </>
            )}
        </StatsSection>
    );
}
