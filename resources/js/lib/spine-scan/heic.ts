import { xsrfHeaders } from '@/lib/http';
import { convert } from '@/routes/spines';

const HEIC_EXTENSION = /\.hei[cf]$/i;
const HEIC_TYPES = new Set([
    'image/heic',
    'image/heif',
    'image/heic-sequence',
    'image/heif-sequence',
]);

/** Browsers often report an empty MIME type for HEIC files, so the extension is checked too. */
export function isHeicPhoto(file: File): boolean {
    return HEIC_TYPES.has(file.type) || HEIC_EXTENSION.test(file.name);
}

export async function convertHeicPhoto(
    file: File,
    signal: AbortSignal,
): Promise<Blob> {
    const body = new FormData();
    body.append('photo', file);

    const response = await fetch(convert.url(), {
        method: 'POST',
        headers: xsrfHeaders(),
        body,
        signal,
    });

    if (!response.ok) {
        throw new Error(
            `HEIC conversion failed with status ${response.status}`,
        );
    }

    return response.blob();
}
