import { Link } from '@inertiajs/react';

/** The one back trail: "Parent / Current" on detail pages, linking to the parent. */
export function PageTrail({
    parentLabel,
    parentHref,
    current,
}: {
    parentLabel: string;
    parentHref: string;
    current?: string;
}) {
    return (
        <Link
            href={parentHref}
            className="self-start text-caption font-semibold text-secondary hover:text-text"
        >
            {parentLabel}
            {current && <span className="text-muted"> / {current}</span>}
        </Link>
    );
}
