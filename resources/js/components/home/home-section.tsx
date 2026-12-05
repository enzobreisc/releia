import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function HomeSection({
    className,
    children,
}: {
    className?: string;
    children: ReactNode;
}) {
    return (
        <section className={cn('border-t border-border pt-9', className)}>
            {children}
        </section>
    );
}
