import { Spine } from '@/components/bookcase/spine';
import { useTranslation } from '@/hooks/use-translation';
import type { SpineBook } from '@/types';

const PREVIEW_SCALE = 0.8;

/** The real spine component, drawn standing and lying, so the photo shows as it will on the shelf. */
export function SpinePreview({
    book,
    spineUrl,
}: {
    book: SpineBook;
    spineUrl: string | null;
}) {
    const { t } = useTranslation();

    return (
        <div
            inert
            aria-label={t('Como aparece na estante')}
            className="flex items-end justify-center gap-8 py-2"
        >
            <figure className="flex flex-col items-center gap-2">
                <Spine
                    book={{
                        ...book,
                        is_lying_down: false,
                        spine_url: spineUrl,
                    }}
                    scale={PREVIEW_SCALE}
                />
                <figcaption className="text-label text-muted">
                    {t('Em pé')}
                </figcaption>
            </figure>
            <figure className="flex flex-col items-center gap-2">
                <Spine
                    book={{ ...book, is_lying_down: true, spine_url: spineUrl }}
                    scale={PREVIEW_SCALE}
                />
                <figcaption className="text-label text-muted">
                    {t('Deitado')}
                </figcaption>
            </figure>
        </div>
    );
}
