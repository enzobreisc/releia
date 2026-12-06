import { useTranslation } from '@/hooks/use-translation';
import { describeLeadership, type Leadership } from '@/lib/leadership';
import type { AuthorsSummary, NamedCount } from '@/types';

const SINGLE_COUNT = 1;

type Labelled = (label: string) => string;

const keepLabel: Labelled = (label) => label;

export function useGenresAuthorsSummary(
    genres: NamedCount[],
    authors: AuthorsSummary,
    booksRead: number,
) {
    const { t, plural, number, translateText } = useTranslation();

    function pairSentence(
        leadership: Extract<Leadership, { kind: 'pair' }>,
        label: Labelled,
    ): string {
        return t(':first e :second empatam na frente, com :count cada.', {
            first: label(leadership.first.label),
            second: label(leadership.second.label),
            count: number(leadership.count),
        });
    }

    function allTiedSentence(count: number): string {
        return t('Nenhum se destaca: cada um tem :count.', {
            count: number(count),
        });
    }

    function genreLeadershipSentence(leadership: Leadership): string {
        switch (leadership.kind) {
            case 'none':
                return '';
            case 'leader':
                return t(
                    leadership.othersAllSingle
                        ? ':leader lidera com :count, e cada um dos outros tem 1.'
                        : ':leader lidera com :count.',
                    {
                        leader: translateText(leadership.leader.label),
                        count: number(leadership.leader.count),
                    },
                );
            case 'pair':
                return pairSentence(leadership, translateText);
            case 'tied':
                return t(':total gêneros empatam na frente, com :count cada.', {
                    total: number(leadership.tiedCount),
                    count: number(leadership.count),
                });
            case 'allTied':
                return allTiedSentence(leadership.count);
        }
    }

    function authorLeadershipSentence(leadership: Leadership): string {
        switch (leadership.kind) {
            case 'none':
                return '';
            case 'leader':
                return t(':leader lidera com :count.', {
                    leader: leadership.leader.label,
                    count: number(leadership.leader.count),
                });
            case 'pair':
                return pairSentence(leadership, keepLabel);
            case 'tied':
                return t(':total autores empatam na frente, com :count cada.', {
                    total: number(leadership.tiedCount),
                    count: number(leadership.count),
                });
            case 'allTied':
                return allTiedSentence(leadership.count);
        }
    }

    const genresLine = [
        t(':genres em :books.', {
            genres: plural(genres.length, 'gênero', 'gêneros'),
            books: plural(booksRead, 'livro', 'livros'),
        }),
        genreLeadershipSentence(describeLeadership(genres, genres.length)),
    ]
        .filter(Boolean)
        .join(' ');

    const authorsLine = isAuthorRepeated(authors)
        ? authorLeadershipSentence(
              describeLeadership(authors.leaders, authors.total),
          )
        : t(':authors, nenhum se repetiu.', {
              authors: plural(
                  authors.total,
                  'autor diferente',
                  'autores diferentes',
              ),
          });

    return { genresLine, authorsLine };
}

function isAuthorRepeated(authors: AuthorsSummary): boolean {
    const [top] = authors.leaders;

    return top !== undefined && top.count > SINGLE_COUNT;
}
