import { useState } from 'react';

export function useProposalSelection(ids: number[]) {
    const [unselectedIds, setUnselectedIds] = useState<number[]>([]);
    const selectedIds = ids.filter((id) => !unselectedIds.includes(id));

    function toggle(id: number) {
        setUnselectedIds((current) =>
            current.includes(id)
                ? current.filter((unselectedId) => unselectedId !== id)
                : [...current, id],
        );
    }

    return {
        selectedIds,
        isSelected: (id: number) => !unselectedIds.includes(id),
        toggle,
    };
}
