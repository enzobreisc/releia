import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { GroupChip } from '@/components/bookcase-setup/group-chip';
import { Dialog, DialogCancelButton } from '@/components/dialog';
import { Button, Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { NAME_MAX_LENGTH } from '@/lib/input-limits';
import { MERGED_NAME_SEPARATOR } from '@/lib/shelf/setup';
import type { ShelfDraft } from '@/lib/shelf/setup';
import type { ShelfGroup } from '@/types';

const MIN_MERGED_GROUPS = 2;
const MERGE_FORM_ID = 'merge-groups-form';

export function MergeGroupsDialog({
    groups,
    onMerge,
    onClose,
}: {
    groups: ShelfGroup[];
    onMerge: (merge: ShelfDraft) => void;
    onClose: () => void;
}) {
    const { t, translateText } = useTranslation();
    const [pickedKeys, setPickedKeys] = useState<string[]>([]);
    const [name, setName] = useState('');
    const [isMissingGroups, setIsMissingGroups] = useState(false);
    const chipsRef = useRef<HTMLDivElement>(null);
    const suggestedName = groups
        .filter((group) => pickedKeys.includes(group.key))
        .map((group) => translateText(group.label))
        .join(MERGED_NAME_SEPARATOR)
        .slice(0, NAME_MAX_LENGTH);

    function toggle(key: string) {
        setIsMissingGroups(false);
        setPickedKeys((picked) =>
            picked.includes(key)
                ? picked.filter((other) => other !== key)
                : [...picked, key],
        );
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        if (pickedKeys.length < MIN_MERGED_GROUPS) {
            setIsMissingGroups(true);
            chipsRef.current?.querySelector('button')?.focus();

            return;
        }

        onMerge({ name: name.trim() || suggestedName, groupKeys: pickedKeys });
        onClose();
    }

    return (
        <Dialog
            title={t('Unir prateleiras')}
            onClose={onClose}
            isDirty={pickedKeys.length > 0 || name !== ''}
            footer={
                <>
                    <DialogCancelButton />
                    <Button type="submit" form={MERGE_FORM_ID}>
                        {t('Unir')}
                    </Button>
                </>
            }
        >
            <form
                id={MERGE_FORM_ID}
                onSubmit={submit}
                noValidate
                className="flex flex-col gap-4"
            >
                <p className="text-caption font-medium text-secondary">
                    {t('Marque os grupos que vão dividir a mesma prateleira.')}
                </p>
                <div ref={chipsRef} className="flex flex-wrap gap-2">
                    {groups.map((group) => (
                        <GroupChip
                            key={group.key}
                            group={group}
                            selected={pickedKeys.includes(group.key)}
                            onToggle={() => toggle(group.key)}
                        />
                    ))}
                </div>
                {isMissingGroups && (
                    <p
                        role="alert"
                        className="text-caption font-semibold text-danger"
                    >
                        {t('Escolha pelo menos dois grupos para unir.')}
                    </p>
                )}
                <Field label={t('Nome')}>
                    <Input
                        maxLength={NAME_MAX_LENGTH}
                        value={name}
                        placeholder={suggestedName}
                        onChange={(event) => setName(event.target.value)}
                    />
                </Field>
            </form>
        </Dialog>
    );
}
