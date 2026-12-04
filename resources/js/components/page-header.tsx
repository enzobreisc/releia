import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

type PageHeaderProps = {
    title: string;
    headTitle?: string;
    description?: string;
    actions?: ReactNode;
};

export function PageHeader({
    title,
    headTitle,
    description,
    actions,
}: PageHeaderProps) {
    return (
        <>
            <Head title={headTitle ?? title} />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div className="flex flex-col gap-1.5">
                    <h1 className="font-display text-display font-bold max-md:text-heading">
                        {title}
                    </h1>
                    {description && (
                        <p className="text-body text-muted">{description}</p>
                    )}
                </div>
                {actions}
            </div>
        </>
    );
}

export function SectionTitle({ children }: { children: string }) {
    return <h2 className="section-label">{children}</h2>;
}

export function DisplayTitle({ children }: { children: ReactNode }) {
    return (
        <h1 className="font-display text-hero font-bold max-md:text-display">
            {children}
        </h1>
    );
}
