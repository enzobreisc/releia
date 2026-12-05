import { STATUS_DOT } from '@/components/book/constants';
import { Button } from '@/components/form';
import { MenuRadioItem, PopoverMenu } from '@/components/menu';
import { STATUS_LABELS } from '@/components/status';
import type { Status } from '@/components/status';
import { useTranslation } from '@/hooks/use-translation';

const STATUS_ORDER: Status[] = ['want_to_read', 'reading', 'read', 'abandoned'];

export function StatusMenu({
    status,
    number,
    onPick,
}: {
    status: Status;
    number: number;
    onPick: (next: Status) => void;
}) {
    const { t } = useTranslation();
    const label = (value: Status) =>
        value === 'want_to_read' && number > 1
            ? t('Quero reler')
            : t(STATUS_LABELS[value]);
    const options = STATUS_ORDER.filter(
        (value) => !(status === 'read' && value === 'abandoned'),
    );

    return (
        <PopoverMenu
            panelClassName="left-0 w-60"
            trigger={({ isOpen, toggle }) => (
                <Button
                    variant="secondary"
                    size="lg"
                    aria-haspopup="menu"
                    aria-expanded={isOpen}
                    onClick={toggle}
                >
                    {label(status)}
                    <span aria-hidden="true">▾</span>
                </Button>
            )}
        >
            {(close) =>
                options.map((value) => (
                    <MenuRadioItem
                        key={value}
                        checked={value === status}
                        dotClassName={
                            value === status ? STATUS_DOT[value] : 'bg-strong'
                        }
                        onClick={() => {
                            close();
                            onPick(value);
                        }}
                    >
                        {label(value)}
                    </MenuRadioItem>
                ))
            }
        </PopoverMenu>
    );
}
