import type { Suggestion } from '@/types';
import { authorsOf } from '../domain/books';
import { matchesAnyAuthor } from '../domain/author-name-match';
import type { ReadModel } from '../domain/read-model';
import { authorNamesOf } from '../domain/suggestions-identity';
import type { BookRow, RecommendationRow } from '../state/types';

/** RecommendationPresenter::card; the based-on title comes from the library. */
export function recommendationCard(
    model: ReadModel,
    recommendation: RecommendationRow,
): Suggestion {
    const basedOn =
        recommendation.based_on_book_id === null
            ? undefined
            : model.bookById.get(recommendation.based_on_book_id);

    return {
        id: recommendation.id,
        title: recommendation.title,
        authors: recommendation.author ?? '',
        cover_url: recommendation.cover_url,
        reason: recommendation.reason,
        pages: recommendation.pages,
        based_on: basedOn?.title ?? null,
        origin: originOf(model, recommendation, basedOn),
        has_editions:
            recommendation.work_key !== null || recommendation.isbn_13 !== null,
    };
}

function originOf(
    model: ReadModel,
    recommendation: RecommendationRow,
    basedOn: BookRow | undefined,
): Suggestion['origin'] {
    if (recommendation.origin === 'assistant') {
        return 'assistant';
    }

    if (basedOn === undefined) {
        return null;
    }

    const basedOnAuthors = authorsOf(model, basedOn.id).map(
        (author) => author.name,
    );
    const sharesAuthor = authorNamesOf(recommendation.author).some((author) =>
        matchesAnyAuthor(author, basedOnAuthors),
    );

    return sharesAuthor ? 'same_author' : null;
}
