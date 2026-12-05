import type { ReactNode } from 'react';

export function StatsSection({
    label,
    value,
    chart,
    footer,
    children,
}: {
    label: string;
    value: string;
    chart?: ReactNode;
    footer?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="flex min-w-0 flex-col gap-6 border-t border-border py-8">
            <div className="grid min-w-0 gap-6 md:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] md:items-center md:gap-10">
                <div className="flex min-w-0 flex-col gap-3">
                    <h2 className="section-label">{label}</h2>
                    <p className="font-display text-hero leading-none font-extrabold tabular-nums">
                        {value}
                    </p>
                    <div className="flex flex-col gap-2 text-body text-secondary">
                        {children}
                    </div>
                </div>
                {chart && <div className="min-w-0">{chart}</div>}
            </div>
            {footer && <div className="min-w-0">{footer}</div>}
        </section>
    );
}
