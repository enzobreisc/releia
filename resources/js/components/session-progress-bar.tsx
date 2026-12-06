import { useTranslation } from '@/hooks/use-translation';

export function SessionProgressBar({
    startPage,
    page,
    pages,
}: {
    startPage: number;
    page: number;
    pages: number;
}) {
    const { t, number } = useTranslation();
    const percent = Math.round((page / pages) * 100);

    return (
        <div className="flex flex-col gap-2.5">
            <div
                role="img"
                aria-label={t(
                    'Página :page de :pages. Nesta sessão: páginas :from a :to.',
                    {
                        page: number(page),
                        pages: number(pages),
                        from: number(startPage),
                        to: number(page),
                    },
                )}
                className="flex h-2.5 gap-0.5 overflow-hidden rounded-full"
            >
                <span
                    className="bg-heat-2"
                    style={{ flex: `${startPage} 1 0` }}
                />
                <span
                    className="bg-accent"
                    style={{ flex: `${page - startPage} 1 0` }}
                />
                <span
                    className="bg-border"
                    style={{ flex: `${pages - page} 1 0` }}
                />
            </div>
            <div className="flex justify-between text-caption text-muted">
                <span>
                    {t('começou na p. :page', { page: number(startPage) })}
                </span>
                <span className="text-text">
                    {t('p. :page de :pages · :percent%', {
                        page,
                        pages,
                        percent,
                    })}
                </span>
            </div>
        </div>
    );
}
