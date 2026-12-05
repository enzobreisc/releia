import type { ReactNode } from 'react';
import { SectionTitle } from '@/components/page-header';

export function SettingsGroup({
    label,
    action,
    children,
}: {
    label: string;
    action?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section
            aria-label={label}
            className="flex flex-col gap-4 border-t border-border pt-6"
        >
            <div className="flex items-baseline justify-between gap-3">
                <SectionTitle>{label}</SectionTitle>
                {action}
            </div>
            {children}
        </section>
    );
}
