import { useEffect, useState } from 'react';
import { useObjectUrl } from '@/hooks/use-object-url';
import { warpSpineImage } from '@/lib/spine-scan/crop';
import type { ScanPhoto } from '@/lib/spine-scan/photo';

/** Encodes the flattened spine at most once per animation frame, so dragging a corner updates the preview live. */
export function useSpinePreview(
    photo: ScanPhoto | null,
    ratio: number,
): string | null {
    const [blob, setBlob] = useState<Blob | null>(null);

    useEffect(() => {
        if (photo === null) {
            setBlob(null);

            return;
        }

        let isActive = true;
        const frame = requestAnimationFrame(() => {
            warpSpineImage(photo.pixels, photo.quad, ratio)
                .then((encoded) => isActive && setBlob(encoded))
                .catch(() => undefined);
        });

        return () => {
            isActive = false;
            cancelAnimationFrame(frame);
        };
    }, [photo, ratio]);

    return useObjectUrl(blob);
}
