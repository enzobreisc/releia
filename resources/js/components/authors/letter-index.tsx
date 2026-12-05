import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export function LetterIndex({
    letters,
    selected,
    onSelect,
}: {
    letters: string[];
    selected: string | null;
    onSelect: (letter: string) => void;
}) {
    const { t } = useTranslation();

    return (
        <nav aria-label={t('Índice')} className="flex flex-wrap gap-1">
            {letters.map((letter) => (
                <button
                    key={letter}
                    type="button"
                    aria-pressed={letter === selected}
                    onClick={() => onSelect(letter)}
                    className={cn(
                        'min-w-6 rounded-sm px-1 py-0.5 text-center font-mono text-label font-semibold text-muted hover:text-text',
                        letter === selected && 'bg-text text-bg',
                    )}
                >
                    {letter}
                </button>
            ))}
        </nav>
    );
}
