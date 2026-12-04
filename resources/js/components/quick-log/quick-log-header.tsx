import { useTranslation } from '@/hooks/use-translation';
import { formatShortcut } from './format-shortcut';
import { WIDGET_REFRESH_URL } from './constants';

export function QuickLogHeader({
    native,
    shortcut,
}: {
    native: boolean;
    shortcut: string;
}) {
    const { t } = useTranslation();

    return (
        <header className="flex items-baseline justify-between">
            <h1 className="font-display text-title font-extrabold in-data-mobile:text-heading">
                {t('Leitura do dia')}
            </h1>
            {native ? (
                <span className="text-label text-muted max-md:hidden">
                    {t(':shortcut abre isto', {
                        shortcut: formatShortcut(shortcut),
                    })}
                </span>
            ) : (
                <a
                    href={WIDGET_REFRESH_URL}
                    className="py-2 text-body font-bold text-link"
                >
                    {t('atualizar widget')}
                </a>
            )}
        </header>
    );
}
