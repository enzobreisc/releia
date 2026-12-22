import { createReadModel } from '../domain/read-model';
import { MAX_SEARCH_LENGTH, searchLibrary } from '../domain/library-search';
import { searchAuthor, searchBook } from '../presenters/search';
import { json, route } from '../server/router';

const UNPROCESSABLE_STATUS = 422;
const TOO_LONG_MESSAGE = `The q field must not be greater than ${MAX_SEARCH_LENGTH} characters.`;

route('GET', '/search', ({ state, today, query }) => {
    const term = (query.get('q') ?? '').trim();

    if (term.length > MAX_SEARCH_LENGTH) {
        return json(
            { message: TOO_LONG_MESSAGE, errors: { q: [TOO_LONG_MESSAGE] } },
            UNPROCESSABLE_STATUS,
        );
    }

    const model = createReadModel(state, today, new Date());
    const results = searchLibrary(model, term);

    return json({
        books: results.books.map((book) => searchBook(model, book)),
        authors: results.authors.map(searchAuthor),
    });
});
