import { normalizeText } from './authors-identity';

const SIMILAR_SURNAME_MIN_LENGTH = 5;
const SIMILAR_SURNAME_DISTANCE = 2;

/** AuthorNameMatch::matchesAny: the same name, a name holding every word of the request, or a similar surname. */
export function matchesAnyAuthor(
    requested: string,
    authors: readonly string[],
): boolean {
    return authors.some((author) => matchesAuthor(requested, author));
}

function matchesAuthor(requested: string, author: string): boolean {
    const wanted = normalizeText(requested);
    const name = normalizeText(author);

    if (wanted === '' || name === '') {
        return false;
    }

    if (wanted === name) {
        return true;
    }

    const words = wanted.split(' ');
    const nameWords = name.split(' ');

    return (
        words.every((word) => nameWords.includes(word)) ||
        isSimilarSurname(lastOf(words), lastOf(nameWords))
    );
}

function isSimilarSurname(surname: string, authorSurname: string): boolean {
    return (
        surname.length >= SIMILAR_SURNAME_MIN_LENGTH &&
        levenshtein(surname, authorSurname) <= SIMILAR_SURNAME_DISTANCE
    );
}

function lastOf(words: readonly string[]): string {
    return words.at(-1) ?? '';
}

function levenshtein(left: string, right: string): number {
    let previous = Array.from(
        { length: right.length + 1 },
        (_, index) => index,
    );

    for (let leftIndex = 1; leftIndex <= left.length; leftIndex++) {
        const current = [leftIndex];

        for (let rightIndex = 1; rightIndex <= right.length; rightIndex++) {
            const substitution =
                (previous[rightIndex - 1] ?? 0) +
                (left[leftIndex - 1] === right[rightIndex - 1] ? 0 : 1);

            current.push(
                Math.min(
                    (previous[rightIndex] ?? 0) + 1,
                    (current[rightIndex - 1] ?? 0) + 1,
                    substitution,
                ),
            );
        }

        previous = current;
    }

    return previous[right.length] ?? 0;
}
