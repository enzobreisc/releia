import { useEffect, useState } from 'react';
import { useObjectUrl } from '@/hooks/use-object-url';
import { cropSpineImage, frameOf } from '@/lib/spine-scan/crop';
import type { SpineImage } from '@/lib/spine-scan/crop';
import type { SpineFraming } from '@/lib/spine-scan/framing';

export type SpinePhoto = { image: SpineImage; framing: SpineFraming };

/** Encodes the framing as the stored WebP at most once per animation frame, so panning and zooming update the preview live. */
export function useSpinePreview(
    photo: SpinePhoto | null,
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
            cropSpineImage(
                photo.image,
                frameOf(photo.image, ratio),
                photo.framing,
            )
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
