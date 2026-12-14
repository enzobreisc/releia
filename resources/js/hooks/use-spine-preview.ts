import { useEffect, useState } from 'react';
import { useObjectUrl } from '@/hooks/use-object-url';
import { cropSpineImage } from '@/lib/spine-scan/crop';
import type { SpineCrop, SpineImage } from '@/lib/spine-scan/crop';

const PREVIEW_DELAY_MS = 250;

export type SpinePhoto = { image: SpineImage; crop: SpineCrop };

/** Encodes the crop as the stored WebP, after a pause so dragging does not re-encode on every frame. */
export function useSpinePreview(photo: SpinePhoto | null): string | null {
    const [blob, setBlob] = useState<Blob | null>(null);

    useEffect(() => {
        if (photo === null) {
            setBlob(null);

            return;
        }

        let isActive = true;
        const timer = setTimeout(() => {
            cropSpineImage(photo.image, photo.crop)
                .then((encoded) => isActive && setBlob(encoded))
                .catch(() => undefined);
        }, PREVIEW_DELAY_MS);

        return () => {
            isActive = false;
            clearTimeout(timer);
        };
    }, [photo]);

    return useObjectUrl(blob);
}
