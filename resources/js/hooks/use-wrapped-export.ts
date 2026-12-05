import { toPng } from 'html-to-image';
import { useRef, useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';

const EXPORT_PIXEL_RATIO = 2;

async function downloadSlide(element: HTMLElement, fileName: string) {
    const dataUrl = await toPng(element, { pixelRatio: EXPORT_PIXEL_RATIO });
    const link = document.createElement('a');
    link.href = dataUrl;
    link.download = fileName;
    link.click();
}

export function useWrappedExport(year: number) {
    const { t } = useTranslation();
    const slideElements = useRef<(HTMLElement | null)[]>([]);
    const [exporting, setExporting] = useState(false);
    const [exportError, setExportError] = useState<string | null>(null);

    function registerSlide(index: number) {
        return (element: HTMLElement | null) => {
            slideElements.current[index] = element;
        };
    }

    async function downloadSlides() {
        setExporting(true);
        setExportError(null);

        try {
            for (const [index, element] of slideElements.current.entries()) {
                if (element) {
                    await downloadSlide(
                        element,
                        `releia-wrapped-${year}-${index + 1}.png`,
                    );
                }
            }
        } catch {
            // Cross-origin external fonts often prevent reading the CSS.
            setExportError(
                t('Não foi possível gerar a imagem. Tente de novo.'),
            );
        } finally {
            setExporting(false);
        }
    }

    return { registerSlide, exporting, exportError, downloadSlides };
}
