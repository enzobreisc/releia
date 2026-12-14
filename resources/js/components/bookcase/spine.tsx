import { Link } from '@inertiajs/react';
import type { CSSProperties, DragEvent, ReactNode } from 'react';
import { useState } from 'react';
import { PublisherMark } from '@/components/bookcase/publisher-mark';
import { CameraIcon, RotateBookIcon } from '@/components/icons';
import { useTranslation } from '@/hooks/use-translation';
import { SPINE_GAP } from '@/lib/shelf/layout';
import { identityFor } from '@/lib/shelf/publisher-identity';
import { spinePaint } from '@/lib/shelf/spine-color';
import { spineSize } from '@/lib/shelf/spine-size';
import { cn } from '@/lib/utils';
import type { SpineBook } from '@/types';
import { show } from '@/routes/books';

const SHADING_UPRIGHT =
    'linear-gradient(90deg, rgb(255 255 255 / .26), rgb(255 255 255 / .07) 20%, transparent 46%, rgb(0 0 0 / .2) 76%, rgb(0 0 0 / .46))';
const SHADING_LYING =
    'linear-gradient(180deg, rgb(255 255 255 / .26), rgb(255 255 255 / .07) 22%, transparent 50%, rgb(0 0 0 / .2) 78%, rgb(0 0 0 / .46))';
const SHADOW_UPRIGHT =
    'inset 0 0 0 1px rgb(0 0 0 / .25), 12px 0 16px -8px rgb(0 0 0 / .65)';
const SHADOW_LYING =
    'inset 0 0 0 1px rgb(0 0 0 / .25), 0 10px 14px -8px rgb(0 0 0 / .65)';
const SELECTED_OUTLINE = 'inset 0 0 0 1px var(--color-strong)';

export type SpineDrag = {
    onStart: () => void;
    onEnd: () => void;
    onDropBefore: () => void;
};

/** Head band and two folds, on the top and bottom of a lying spine. */
function Folds({ lying }: { lying: boolean }) {
    return (
        <>
            <span
                aria-hidden
                className={cn(
                    'pointer-events-none absolute bg-black/40',
                    lying ? 'inset-y-0 left-0 w-1.5' : 'inset-x-0 top-0 h-1.5',
                )}
            />
            <span
                aria-hidden
                className={cn(
                    'pointer-events-none absolute bg-linear-to-r from-black/40 to-white/15',
                    lying
                        ? 'inset-x-0 top-1 h-0.5 bg-linear-to-b'
                        : 'inset-y-0 left-1 w-0.5',
                )}
            />
            <span
                aria-hidden
                className={cn(
                    'pointer-events-none absolute bg-linear-to-r from-white/10 to-black/35',
                    lying
                        ? 'inset-x-0 bottom-1 h-0.5 bg-linear-to-b'
                        : 'inset-y-0 right-1 w-0.5',
                )}
            />
        </>
    );
}

function SpineLabel({ book, lying }: { book: SpineBook; lying: boolean }) {
    const identity = identityFor(book.publisher_key);

    return (
        <span
            className={cn(
                'relative z-10 flex min-h-0 min-w-0 items-center',
                lying
                    ? 'h-full flex-row gap-2.5 pr-3 pl-5'
                    : 'w-full flex-col gap-2.5 py-3',
            )}
        >
            <span className={cn(lying ? 'shrink-0' : 'w-full')}>
                <PublisherMark device={identity.device} />
            </span>
            <span
                className={cn(
                    'font-display text-body leading-tight font-bold',
                    lying
                        ? 'truncate'
                        : 'line-clamp-2 min-h-0 flex-1 [writing-mode:vertical-rl]',
                )}
            >
                {book.title}
            </span>
            {book.author_surname !== '' && (
                <span
                    className={cn(
                        'shrink-0 truncate font-sans text-label font-bold tracking-[.08em] uppercase opacity-75',
                        !lying && '[writing-mode:vertical-rl]',
                    )}
                >
                    {book.author_surname}
                </span>
            )}
        </span>
    );
}

/** The photo is stored upright; a lying spine turns it counter-clockwise so the head of the book is on the left. */
function SpinePhoto({
    url,
    lying,
    width,
    height,
}: {
    url: string;
    lying: boolean;
    width: number;
    height: number;
}) {
    return (
        <img
            src={url}
            alt=""
            aria-hidden
            className={cn(
                'pointer-events-none absolute object-cover',
                lying
                    ? 'top-1/2 left-1/2 max-w-none -translate-x-1/2 -translate-y-1/2 -rotate-90'
                    : 'inset-0 size-full',
            )}
            style={lying ? { width: height, height: width } : undefined}
        />
    );
}

function SpineSurface({
    book,
    lying,
    isSelected,
    width,
    height,
}: {
    book: SpineBook;
    lying: boolean;
    isSelected: boolean;
    width: number;
    height: number;
}): ReactNode {
    if (isSelected) {
        return null;
    }

    return (
        <>
            {book.spine_url !== null && (
                <SpinePhoto
                    url={book.spine_url}
                    lying={lying}
                    width={width}
                    height={height}
                />
            )}
            <span
                aria-hidden
                className="pointer-events-none absolute inset-0"
                style={{
                    backgroundImage: lying ? SHADING_LYING : SHADING_UPRIGHT,
                }}
            />
            <Folds lying={lying} />
            {book.spine_url === null && (
                <SpineLabel book={book} lying={lying} />
            )}
        </>
    );
}

/** A spine opens the book page; with `onSelect` it is a button that pulls the book out, and it stays in place as an empty outline while pulled. */
export function Spine({
    book,
    scale,
    drag,
    onTogglePosture,
    onSelect,
    onScan,
    isSelected = false,
    className,
}: {
    book: SpineBook;
    scale: number;
    /** Without it the spine cannot be dragged or dropped on. */
    drag?: SpineDrag;
    /** Without it the book cannot be laid down or stood up. */
    onTogglePosture?: () => void;
    /** Without it the spine links to the book page. */
    onSelect?: () => void;
    /** Without it the spine cannot be photographed from the shelf. */
    onScan?: () => void;
    isSelected?: boolean;
    className?: string;
}) {
    const { t } = useTranslation();
    const [isDropTarget, setIsDropTarget] = useState(false);
    const { width, height } = spineSize(book, scale);
    const paint = spinePaint(book);
    const lying = book.is_lying_down;
    const tip = [book.title, book.author, book.publisher]
        .filter(Boolean)
        .join(' — ');
    const surfaceStyle: CSSProperties = isSelected
        ? { boxShadow: SELECTED_OUTLINE }
        : {
              backgroundColor:
                  book.spine_url === null ? paint.ground : undefined,
              color: paint.ink,
              boxShadow: lying ? SHADOW_LYING : SHADOW_UPRIGHT,
          };
    const surfaceProps = {
        title: tip,
        'aria-label': tip,
        draggable: drag !== undefined,
        style: surfaceStyle,
        className: cn(
            'relative isolate flex size-full items-stretch overflow-hidden rounded-tile transition-transform duration-150 motion-reduce:transition-none',
            !isSelected &&
                'hover:-translate-y-1.5 focus-visible:-translate-y-1.5',
            isDropTarget && 'outline-2 outline-offset-1 outline-accent',
        ),
        onDragStart: drag?.onStart,
        onDragEnd: drag?.onEnd,
        onDragOver: (event: DragEvent<HTMLElement>) => {
            if (drag) {
                event.preventDefault();
                setIsDropTarget(true);
            }
        },
        onDragLeave: () => setIsDropTarget(false),
        onDrop: (event: DragEvent<HTMLElement>) => {
            event.preventDefault();
            event.stopPropagation();
            setIsDropTarget(false);
            drag?.onDropBefore();
        },
    };
    const contents = (
        <SpineSurface
            book={book}
            lying={lying}
            isSelected={isSelected}
            width={width}
            height={height}
        />
    );

    return (
        <div
            className={cn('group/spine relative shrink-0', className)}
            style={{ width, height, marginRight: SPINE_GAP }}
        >
            {onSelect ? (
                <button
                    type="button"
                    aria-pressed={isSelected}
                    onClick={onSelect}
                    {...surfaceProps}
                >
                    {contents}
                </button>
            ) : (
                <Link href={show.url(book.id)} {...surfaceProps}>
                    {contents}
                </Link>
            )}
            {onScan && (
                <button
                    type="button"
                    onClick={onScan}
                    aria-label={t('Escanear lombada')}
                    title={t('Escanear lombada')}
                    className="absolute top-1 left-1 z-20 inline-flex size-6 items-center justify-center rounded-full bg-elevated text-secondary opacity-0 shadow-float transition-opacity group-focus-within/spine:opacity-100 group-hover/spine:opacity-100 hover:text-text focus-visible:opacity-100 motion-reduce:transition-none"
                >
                    <CameraIcon width={12} height={12} />
                </button>
            )}
            {onTogglePosture && (
                <button
                    type="button"
                    onClick={onTogglePosture}
                    aria-label={
                        book.is_lying_down
                            ? t('Colocar em pé')
                            : t('Deitar o livro')
                    }
                    title={
                        book.is_lying_down
                            ? t('Colocar em pé')
                            : t('Deitar o livro')
                    }
                    className="absolute top-1 right-1 z-20 inline-flex size-6 items-center justify-center rounded-full bg-elevated text-secondary opacity-0 shadow-float transition-opacity group-focus-within/spine:opacity-100 group-hover/spine:opacity-100 hover:text-text focus-visible:opacity-100 motion-reduce:transition-none"
                >
                    <RotateBookIcon width={12} height={12} />
                </button>
            )}
        </div>
    );
}
