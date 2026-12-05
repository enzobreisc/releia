import { useTranslation } from '@/hooks/use-translation';
import type { AuthorsSummary, NamedCount } from '@/types';

const SINGLE_COUNT = 1;

function findLeader(genres: NamedCount[]): NamedCount | null {
    return genres.reduce<NamedCount | null>(
        (top, genre) => (top === null || genre.count > top.count ? genre : top),
        null,
    );
}

export function useGenresAuthorsSummary(
    genres: NamedCount[],
    authors: AuthorsSummary,
    booksRead: number,
) {
    const { t, plural, number, translateText } = useTranslation();
    const genreLeader = findLeader(genres);
    const others = genres.filter((genre) => genre !== genreLeader);
    const othersAllSingle =
        others.length > 0 &&
        others.every((genre) => genre.count === SINGLE_COUNT);

    const genresLine =
        genreLeader === null
            ? ''
            : [
                  t(':genres em :books.', {
                      genres: plural(genres.length, 'gênero', 'gêneros'),
                      books: plural(booksRead, 'livro', 'livros'),
                  }),
                  t(
                      othersAllSingle
                          ? ':leader lidera com :count, e cada um dos outros tem 1.'
                          : ':leader lidera com :count.',
                      {
                          leader: translateText(genreLeader.label),
                          count: number(genreLeader.count),
                      },
                  ),
              ].join(' ');

    const authorLeader = authors.leader;
    const authorsLine =
        authorLeader === null || authorLeader.count === SINGLE_COUNT
            ? t(':authors, nenhum se repetiu.', {
                  authors: plural(
                      authors.total,
                      'autor diferente',
                      'autores diferentes',
                  ),
              })
            : t(':leader lidera com :count.', {
                  leader: authorLeader.label,
                  count: number(authorLeader.count),
              });

    return { genresLine, authorsLine };
}
