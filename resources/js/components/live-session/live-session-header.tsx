import { Link } from '@inertiajs/react';
import { ArrowLeftIcon } from '@/components/icons';
import { useTranslation } from '@/hooks/use-translation';

type LiveSessionHeaderProps = {
    bookUrl: string;
    startedAt: string;
    now: Date;
};

export function LiveSessionHeader({
    bookUrl,
    startedAt,
    now,
}: LiveSessionHeaderProps) {
    const { t, clockTime } = useTranslation();

    return (
        <header className="relative flex items-center justify-between px-14 pt-9 app-drag max-md:px-4.5">
            <Link
                href={bookUrl}
                className="flex h-11 items-center gap-2.5 text-caption font-semibold text-secondary app-no-drag hover:text-text"
            >
                <ArrowLeftIcon />
                {t('Sair da sessão')}
                <kbd className="text-label font-normal text-muted max-md:hidden">
                    esc
                </kbd>
            </Link>
            <div className="flex items-baseline gap-4">
                <span className="text-caption text-muted max-md:hidden">
                    {t('iniciada às :time', {
                        time: clockTime(new Date(startedAt)),
                    })}
                </span>
                <span className="font-mono text-title font-medium">
                    {clockTime(now)}
                </span>
            </div>
        </header>
    );
}
