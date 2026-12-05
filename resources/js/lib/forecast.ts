import type { Forecast } from '@/types';

const MAX_BOOK_SQUARES = 100;
const MIN_BOOKS_PER_SQUARE = 1;

export type BookSquareState = 'read' | 'projected' | 'remaining';

type BookSquares = {
    booksPerSquare: number;
    states: BookSquareState[];
};

/** Caps the squares so a January projection of thousands of books still fits on screen. */
export function calculateBookSquares(forecast: Forecast): BookSquares {
    const total = Math.max(
        forecast.goal ?? 0,
        forecast.projection,
        forecast.books,
    );
    const booksPerSquare = Math.max(
        MIN_BOOKS_PER_SQUARE,
        Math.ceil(total / MAX_BOOK_SQUARES),
    );
    const squareCount = Math.ceil(total / booksPerSquare);
    const readCount = Math.round(forecast.books / booksPerSquare);
    const projectedCount = Math.max(
        readCount,
        Math.round(forecast.projection / booksPerSquare),
    );

    return {
        booksPerSquare,
        states: Array.from({ length: squareCount }, (_, index) =>
            squareState(index, readCount, projectedCount),
        ),
    };
}

function squareState(
    index: number,
    readCount: number,
    projectedCount: number,
): BookSquareState {
    if (index < readCount) {
        return 'read';
    }

    return index < projectedCount ? 'projected' : 'remaining';
}
