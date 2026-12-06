import { useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { coverBackground } from '@/lib/cover-tone';
import { cn } from '@/lib/utils';

export function BookCover({
    src,
    title,
    author,
    className,
}: {
    src: string | null;
    title: string;
    author?: string | null;
    className?: string;
}) {
    const { t } = useTranslation();
    const [failedSrc, setFailedSrc] = useState<string | null>(null);
    const imageSrc = src === failedSrc ? null : src;

    return (
        <div
            className={cn(
                '@container relative aspect-[2/3] shrink-0 overflow-hidden rounded-cover bg-elevated shadow-cover',
                className,
            )}
        >
            {imageSrc ? (
                <img
                    src={imageSrc}
                    alt={t('Capa de :title', { title })}
                    loading="lazy"
                    onError={() => setFailedSrc(imageSrc)}
                    className="size-full object-cover"
                />
            ) : (
                <span
                    className="absolute inset-0 flex flex-col justify-between gap-1 p-[9%] text-left text-white"
                    style={{ background: coverBackground(title) }}
                >
                    <span className="line-clamp-4 font-display text-[clamp(9px,11cqw,15px)] leading-[1.12] font-bold break-words hyphens-auto">
                        {title}
                    </span>
                    {author && (
                        <span className="line-clamp-2 hidden text-[clamp(7px,6cqw,11px)] leading-[1.2] font-medium break-words opacity-75 @min-[56px]:block">
                            {author}
                        </span>
                    )}
                </span>
            )}
        </div>
    );
}
