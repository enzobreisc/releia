import { Spine } from '@/components/bookcase/spine';
import { useTranslation } from '@/hooks/use-translation';
import type { SpineBook } from '@/types';

const PREVIEW_SCALE = 0.8;

/** The real spine component, drawn standing, so the photo shows as it will on the shelf. */
export function SpinePreview({
    book,
    spineUrl,
    spineRatio,
}: {
    book: SpineBook;
    spineUrl: string | null;
    spineRatio: number;
}) {
    const { t } = useTranslation();

    return (
        <div
            inert
            aria-label={t('Como aparece na estante')}
            className="flex justify-center py-2"
        >
            <Spine
                book={{
                    ...book,
                    is_lying_down: false,
                    spine_url: spineUrl,
                    spine_ratio: spineRatio,
                }}
                scale={PREVIEW_SCALE}
            />
        </div>
    );
}
