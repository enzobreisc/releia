import type { CSSProperties } from 'react';
import { BookCover } from '@/components/book-cover';
import { PublisherMark } from '@/components/bookcase/publisher-mark';
import { identityFor } from '@/lib/shelf/publisher-identity';
import { spinePaint } from '@/lib/shelf/spine-color';
import type { SpineBook } from '@/types';

export const BOOK_WIDTH = 220;
export const BOOK_HEIGHT = 330;
const BOOK_DEPTH = 56;
const TILT_X_DEGREES = -9;
const TILT_Y_DEGREES = 28;
const PERSPECTIVE_PX = 1500;
const PAGE_EDGES =
    'repeating-linear-gradient(180deg, var(--color-secondary) 0 1px, var(--color-muted) 1px 2px)';
const FLOOR_SHADOW =
    'radial-gradient(50% 50% at 50% 50%, rgb(0 0 0 / .75), transparent 70%)';
const HALF_DEPTH = BOOK_DEPTH / 2;
const HALF_WIDTH = BOOK_WIDTH / 2;
const HALF_HEIGHT = BOOK_HEIGHT / 2;

/** Faces are positioned at the edges of the box, then pushed out by half the box size along their normal. */
const FACE_BASE: CSSProperties = {
    position: 'absolute',
    backfaceVisibility: 'hidden',
};
const SIDE_FACE: CSSProperties = {
    ...FACE_BASE,
    width: BOOK_DEPTH,
    height: BOOK_HEIGHT,
    left: HALF_WIDTH - HALF_DEPTH,
    top: 0,
};
const CAP_FACE: CSSProperties = {
    ...FACE_BASE,
    width: BOOK_WIDTH,
    height: BOOK_DEPTH,
    left: 0,
    top: HALF_HEIGHT - HALF_DEPTH,
    background: PAGE_EDGES,
};

/** A book in CSS 3D: the cover faces the viewer, with the spine and page edges built around it. */
export function Book3D({ book }: { book: SpineBook }) {
    const paint = spinePaint(book);
    const identity = identityFor(book.publisher_key);

    return (
        <div
            aria-hidden
            className="relative"
            style={{
                width: BOOK_WIDTH,
                height: BOOK_HEIGHT,
                perspective: PERSPECTIVE_PX,
            }}
        >
            <div
                className="relative size-full transition-transform duration-500 motion-reduce:transition-none"
                style={{
                    transformStyle: 'preserve-3d',
                    transform: `rotateX(${TILT_X_DEGREES}deg) rotateY(${TILT_Y_DEGREES}deg)`,
                }}
            >
                <div
                    style={{
                        ...FACE_BASE,
                        inset: 0,
                        transform: `translateZ(${HALF_DEPTH}px)`,
                    }}
                >
                    <BookCover
                        src={book.cover_url}
                        title={book.title}
                        author={book.authors}
                        className="size-full rounded-none shadow-none"
                    />
                </div>
                <div
                    style={{
                        ...FACE_BASE,
                        inset: 0,
                        background: paint.ground,
                        transform: `rotateY(180deg) translateZ(${HALF_DEPTH}px)`,
                    }}
                />
                <div
                    style={{
                        ...SIDE_FACE,
                        background: paint.ground,
                        color: paint.ink,
                        transform: `rotateY(-90deg) translateZ(${HALF_WIDTH}px)`,
                    }}
                    className="flex flex-col items-center justify-between py-3"
                >
                    <PublisherMark device={identity.device} />
                    <span className="font-display text-body leading-tight font-bold [writing-mode:vertical-rl]">
                        {book.title}
                    </span>
                </div>
                <div
                    style={{
                        ...SIDE_FACE,
                        background: PAGE_EDGES,
                        transform: `rotateY(90deg) translateZ(${HALF_WIDTH}px)`,
                    }}
                />
                <div
                    style={{
                        ...CAP_FACE,
                        transform: `rotateX(90deg) translateZ(${HALF_HEIGHT}px)`,
                    }}
                />
                <div
                    style={{
                        ...CAP_FACE,
                        transform: `rotateX(-90deg) translateZ(${HALF_HEIGHT}px)`,
                    }}
                />
            </div>
            <div
                className="absolute -bottom-6 left-1/2 h-11 w-90 -translate-x-1/2 blur-[6px]"
                style={{ background: FLOOR_SHADOW }}
            />
        </div>
    );
}
