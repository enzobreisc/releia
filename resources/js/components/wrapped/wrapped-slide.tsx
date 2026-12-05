import type { ReactNode } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export type WrappedSlideTone = 'heat-1' | 'heat-2' | 'heat-4' | 'surface';

const slideTones: Record<WrappedSlideTone, string> = {
    'heat-1': 'bg-heat-1 text-text',
    'heat-2': 'bg-heat-2 text-text',
    'heat-4': 'bg-heat-4 text-bg',
    surface: 'bg-elevated text-text',
};

export function WrappedSlide({
    position,
    tone,
    registerRef,
    children,
}: {
    position: number;
    tone: WrappedSlideTone;
    registerRef: (element: HTMLElement | null) => void;
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex min-w-0 flex-col gap-3">
            <p className="section-label">
                {t('Slide :n de 4', { n: position })}
            </p>
            <article
                ref={registerRef}
                className={cn(
                    'flex aspect-[3/4] flex-1 flex-col gap-6 rounded-md p-6 inset-ring inset-ring-border',
                    slideTones[tone],
                )}
            >
                {children}
                <span className="mt-auto font-brand text-caption font-bold opacity-70">
                    releia
                </span>
            </article>
        </div>
    );
}

export function SlideLabel({ children }: { children: string }) {
    return (
        <p className="text-label font-bold tracking-[0.08em] uppercase opacity-75">
            {children}
        </p>
    );
}

export function SlideFigure({
    value,
    label,
}: {
    value: string;
    label: string;
}) {
    return (
        <div className="flex min-w-0 flex-col gap-2">
            <span className="font-display text-hero leading-none font-extrabold break-words">
                {value}
            </span>
            <span className="text-title opacity-80">{label}</span>
        </div>
    );
}
