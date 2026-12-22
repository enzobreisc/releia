import { buttonClass } from '@/components/form';
import { SCAN_SHORTCUT_URL } from './constants';

export function ScanNextLink({
    label,
    variant = 'primary',
}: {
    label: string;
    variant?: 'primary' | 'secondary' | 'text';
}) {
    return (
        <a
            href={SCAN_SHORTCUT_URL}
            className={buttonClass({
                variant,
                size: 'lg',
                className: 'w-full justify-center',
            })}
        >
            {label}
        </a>
    );
}
