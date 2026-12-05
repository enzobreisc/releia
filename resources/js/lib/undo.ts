import { router } from '@inertiajs/react';
import { undo } from '@/routes';

/** Undo lasts for a minute (UndoService::TTL_SECONDS). */
export const UNDO_WINDOW_MS = 60_000;

export function undoRequest(token: string) {
    router.post(undo(token).url, {}, { preserveScroll: true });
}
