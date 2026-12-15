import type { SVGProps } from 'react';
import { useTranslation } from '@/hooks/use-translation';

export type IconProps = SVGProps<SVGSVGElement>;

function LineIcon({ children, ...props }: IconProps) {
    return (
        <svg
            aria-hidden="true"
            width="16"
            height="16"
            viewBox="0 0 16 16"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="shrink-0"
            {...props}
        >
            {children}
        </svg>
    );
}

export function RotateBookIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <rect x="2" y="2" width="4.5" height="9" rx="1" />
            <path d="M9 14h5" />
            <path d="M11.5 14v-4" />
            <path d="M9.5 11.5 11.5 9.5l2 2" />
        </LineIcon>
    );
}

export function CameraIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M2 5h2.5L6 3h4l1.5 2H14v8H2z" />
            <circle cx="8" cy="8.5" r="2.2" />
        </LineIcon>
    );
}

export function HomeIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M2 12.5h12" />
            <path d="M4.5 12.5a3.5 3.5 0 0 1 7 0" />
            <path d="M8 3.5v2M3.6 6.6l1.3 1.1M12.4 6.6l-1.3 1.1" />
        </LineIcon>
    );
}

export function LibraryIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M2 13.5h12" />
            <rect x="3" y="3.5" width="2.5" height="10" />
            <rect x="6.5" y="5.5" width="2.5" height="8" />
            <path d="m10.2 6.2 2.3-.6 2 7.3-2.3.6z" />
        </LineIcon>
    );
}

export function QueueIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <rect x="2.5" y="10.5" width="11" height="3" />
            <rect x="3.5" y="6.75" width="9" height="3" />
            <rect x="2.5" y="3" width="10" height="3" />
        </LineIcon>
    );
}

export function ShoppingIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M3.5 5.5h9l-.8 8H4.3z" />
            <path d="M6 5.5v-1a2 2 0 0 1 4 0v1" />
        </LineIcon>
    );
}

export function ProfileIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <circle cx="8" cy="8" r="6" />
            <circle cx="8" cy="6.8" r="2" />
            <path d="M4.4 12.3c.8-1.5 2-2.2 3.6-2.2s2.8.7 3.6 2.2" />
        </LineIcon>
    );
}

export function SettingsIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M2.5 4.5h11M2.5 11.5h11" />
            <circle cx="6" cy="4.5" r="1.6" />
            <circle cx="10" cy="11.5" r="1.6" />
        </LineIcon>
    );
}

export function StatsIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M2.5 13.5h11" />
            <path d="m3 10.5 3-3 2.5 2 4.5-5" />
        </LineIcon>
    );
}

export function WrappedIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <circle cx="8" cy="6.5" r="3.5" />
            <path d="m6 9.6-1 3.9 3-1.5 3 1.5-1-3.9" />
        </LineIcon>
    );
}

export function SuggestionsIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <circle cx="8" cy="8" r="5.5" />
            <path d="m10.4 5.6-1.5 3.3-3.3 1.5 1.5-3.3z" />
        </LineIcon>
    );
}

export function SearchIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <circle cx="7" cy="7" r="4" />
            <path d="m10 10 3.5 3.5" />
        </LineIcon>
    );
}

export function PlusIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M8 3v10M3 8h10" />
        </LineIcon>
    );
}

export function ClockIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <circle cx="8" cy="8" r="6" />
            <path d="M8 5v3.5l2 1.5" />
        </LineIcon>
    );
}

export function GripIcon(props: IconProps) {
    return (
        <svg
            aria-hidden="true"
            width="12"
            height="16"
            viewBox="0 0 12 16"
            fill="currentColor"
            className="shrink-0"
            {...props}
        >
            {[3, 8, 13].flatMap((y) =>
                [3.5, 8.5].map((x) => (
                    <circle key={`${x}-${y}`} cx={x} cy={y} r="1.2" />
                )),
            )}
        </svg>
    );
}

export function SidebarCollapseIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <rect x="2.5" y="3" width="11" height="10" rx="1.5" />
            <path d="M6.5 3v10" />
            <path d="M11 6l-2 2 2 2" />
        </LineIcon>
    );
}

export function SidebarExpandIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <rect x="2.5" y="3" width="11" height="10" rx="1.5" />
            <path d="M6.5 3v10" />
            <path d="M9 6l2 2-2 2" />
        </LineIcon>
    );
}

export function LogoMark({ size = 24 }: { size?: number }) {
    const { t } = useTranslation();
    const cells = [
        ['#17365F', '#1F55A8', '#5B9BFF'],
        ['#1F55A8', '#5B9BFF', '#1F55A8'],
        ['#5B9BFF', '#1F55A8', '#17365F'],
    ];

    return (
        <svg
            role="img"
            aria-label={t('Logo da releia')}
            width={size}
            height={size}
            viewBox="0 0 64 64"
            className="shrink-0"
        >
            {cells.flatMap((row, y) =>
                row.map((fill, x) => (
                    <rect
                        key={`${x}-${y}`}
                        x={7 + x * 18}
                        y={7 + y * 18}
                        width="14"
                        height="14"
                        rx="3"
                        fill={fill}
                    />
                )),
            )}
        </svg>
    );
}

export function AuthorsIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M13.5 2.5C8.5 3 5.5 6.5 4.5 11.5" />
            <path d="M13.5 2.5c-.5 4-3 6.6-7.2 7.6" />
            <path d="M2.5 13.5l2-2" />
        </LineIcon>
    );
}

export function TimelineIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M2 8h12" />
            <circle cx="4" cy="8" r="1.6" />
            <circle cx="8.5" cy="8" r="1.6" />
            <path d="M12.5 5.5v5" />
        </LineIcon>
    );
}

export function ArrowLeftIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M10 3 5 8l5 5" />
        </LineIcon>
    );
}

export function PauseIcon(props: IconProps) {
    return (
        <svg
            aria-hidden="true"
            width="26"
            height="26"
            viewBox="0 0 24 24"
            fill="currentColor"
            className="shrink-0"
            {...props}
        >
            <rect x="6" y="5" width="4" height="14" rx="1.2" />
            <rect x="14" y="5" width="4" height="14" rx="1.2" />
        </svg>
    );
}

export function PlayIcon(props: IconProps) {
    return (
        <svg
            aria-hidden="true"
            width="26"
            height="26"
            viewBox="0 0 24 24"
            fill="currentColor"
            className="shrink-0"
            {...props}
        >
            <path d="M8 5.2v13.6a1 1 0 0 0 1.5.86l11-6.8a1 1 0 0 0 0-1.72l-11-6.8A1 1 0 0 0 8 5.2z" />
        </svg>
    );
}

export function MoreIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M2.5 4.5h11" />
            <path d="M2.5 8h11" />
            <path d="M2.5 11.5h11" />
        </LineIcon>
    );
}

export function ChevronRightIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="m6 3.5 4.5 4.5L6 12.5" />
        </LineIcon>
    );
}

export function AssistantIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="M3 3.5h10v7H8l-3 2.5v-2.5H3z" />
        </LineIcon>
    );
}

export function CheckIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="m3.5 8.5 3 3 6-7" />
        </LineIcon>
    );
}

export function CloseIcon(props: IconProps) {
    return (
        <LineIcon {...props}>
            <path d="m4 4 8 8" />
            <path d="m12 4-8 8" />
        </LineIcon>
    );
}
