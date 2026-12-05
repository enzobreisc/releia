import { buttonClass } from '@/components/form';
import type { Option } from '@/types';

/** A native select drawn as a pill: the visible text is the label and the value, the select sits invisibly on top. */
export function PillSelect({
    label,
    value,
    options,
    onChange,
}: {
    label: string;
    value: string;
    options: Option[];
    onChange: (value: string) => void;
}) {
    const selected = options.find((option) => option.value === value);

    return (
        <div className="group relative inline-flex rounded-full has-focus-visible:ring-3 has-focus-visible:ring-accent/20">
            <span
                aria-hidden="true"
                className={buttonClass({
                    variant: 'secondary',
                    className: 'group-hover:bg-active',
                })}
            >
                {label}: {selected?.label}
            </span>
            <select
                aria-label={label}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="absolute inset-0 size-full cursor-pointer appearance-none opacity-0 focus-visible:outline-none"
            >
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </div>
    );
}
