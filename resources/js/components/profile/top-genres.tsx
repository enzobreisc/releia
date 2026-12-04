import { Chip } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { GenreCount } from './types';

export function TopGenres({ genres }: { genres: GenreCount[] }) {
    const { t, translateText } = useTranslation();

    return (
        <div className="flex flex-col gap-2.5">
            <span className="text-caption font-bold text-muted">
                {t('gêneros mais lidos')}
            </span>
            <div className="flex flex-wrap gap-1.5">
                {genres.map((genre) => (
                    <Chip
                        key={genre.label}
                        tone="accent"
                        title={`${translateText(genre.label)}: ${genre.count}`}
                        className="max-w-full"
                    >
                        <span className="truncate">
                            {translateText(genre.label)}
                        </span>
                    </Chip>
                ))}
            </div>
        </div>
    );
}
