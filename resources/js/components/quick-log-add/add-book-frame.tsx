import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Toaster } from '@/components/toaster';
import { useTranslation } from '@/hooks/use-translation';
import { quickLog } from '@/routes';

export function AddBookFrame({
    title,
    closeLabel,
    children,
}: {
    title: string;
    closeLabel: string;
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <div
            data-mobile=""
            className="flex h-dvh flex-col gap-5.5 overflow-y-auto bg-bg px-5 pt-[max(1.25rem,env(safe-area-inset-top))] pb-[max(1.25rem,env(safe-area-inset-bottom))] text-text"
        >
            <Head title={t('Adicionar livro')} />

            <header className="flex items-start justify-between gap-3">
                <h1 className="font-display text-heading font-bold">{title}</h1>
                <Link
                    href={quickLog.url()}
                    className="flex min-h-11 items-center text-body font-bold text-link"
                >
                    {closeLabel}
                </Link>
            </header>

            {children}

            <Toaster variant="bar" />
        </div>
    );
}
