import type { ReactNode } from 'react';

export function BookSection({
    id,
    title,
    children,
}: {
    id: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <section
            id={id}
            aria-labelledby={`${id}-title`}
            className="flex scroll-mt-6 flex-col gap-3.5"
        >
            <h2
                id={`${id}-title`}
                className="font-display text-title font-extrabold"
            >
                {title}
            </h2>
            {children}
        </section>
    );
}
