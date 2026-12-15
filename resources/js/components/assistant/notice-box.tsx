import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function NoticeBox({
    isWarning = false,
    children,
}: {
    isWarning?: boolean;
    children: ReactNode;
}) {
    return (
        <section
            className={cn(
                'flex flex-col gap-2.5 rounded-md p-4.5',
                isWarning
                    ? 'bg-warn-fill inset-ring inset-ring-warn-line'
                    : 'bg-surface inset-ring inset-ring-border',
            )}
        >
            {children}
        </section>
    );
}
