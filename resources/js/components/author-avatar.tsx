import { useState } from 'react';
import { cn } from '@/lib/utils';
import { initialsOf } from '@/lib/initials';

/** Decorative: the name is always next to it. */
export function AuthorAvatar({
    name,
    photoUrl,
    className,
}: {
    name: string;
    photoUrl: string | null;
    className?: string;
}) {
    return (
        <span
            aria-hidden="true"
            className={cn(
                'relative flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-active font-extrabold text-link inset-ring inset-ring-strong',
                className,
            )}
        >
            {initialsOf(name)}
            {photoUrl && <AuthorPhoto key={photoUrl} src={photoUrl} />}
        </span>
    );
}

/** Stays transparent until loaded, so a slow or broken photo leaves the monogram visible. */
function AuthorPhoto({ src }: { src: string }) {
    const [isLoaded, setIsLoaded] = useState(false);

    return (
        <img
            src={src}
            alt=""
            loading="lazy"
            onLoad={() => setIsLoaded(true)}
            className={cn(
                'absolute inset-0 size-full object-cover transition-opacity',
                isLoaded ? 'opacity-100' : 'opacity-0',
            )}
        />
    );
}
