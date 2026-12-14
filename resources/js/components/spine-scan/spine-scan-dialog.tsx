import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { ScanEditor } from '@/components/spine-scan/scan-editor';
import { SpinePhotoPicker } from '@/components/spine-scan/spine-photo-picker';
import { SpinePreview } from '@/components/spine-scan/spine-preview';
import { Button } from '@/components/form';
import { Dialog } from '@/components/dialog';
import type { SpineScanQueue } from '@/hooks/use-spine-scan';
import { useSpinePreview } from '@/hooks/use-spine-preview';
import { useTranslation } from '@/hooks/use-translation';
import { SPINE_IMAGE_TYPE, warpSpineImage } from '@/lib/spine-scan/crop';
import { convertHeicPhoto, isHeicPhoto } from '@/lib/spine-scan/heic';
import { isScannable, scanPhotoOf } from '@/lib/spine-scan/photo';
import type { ScanPhoto } from '@/lib/spine-scan/photo';
import { standingRatio } from '@/lib/spine-scan/spine-book';
import { store } from '@/routes/spines';
import type { SpineBook } from '@/types';

const UPLOAD_FILE_NAME = 'spine.webp';

export function SpineScanDialog({
    book,
    queue,
    onClose,
}: {
    book: SpineBook;
    queue: SpineScanQueue | null;
    onClose: () => void;
}) {
    const { t, number } = useTranslation();
    const [photo, setPhoto] = useState<ScanPhoto | null>(null);
    const [pickError, setPickError] = useState<string | null>(null);
    const [saveError, setSaveError] = useState<string | null>(null);
    const [isSaving, setIsSaving] = useState(false);
    const [isConverting, setIsConverting] = useState(false);
    const pickAbort = useRef<AbortController | null>(null);
    const ratio = standingRatio(book);
    const previewUrl = useSpinePreview(photo, ratio);
    const canSave = photo !== null && isScannable(photo);

    useEffect(() => () => pickAbort.current?.abort(), []);

    async function pickPhoto(file: File) {
        const controller = new AbortController();
        const needsConversion = isHeicPhoto(file);

        pickAbort.current?.abort();
        pickAbort.current = controller;
        setPickError(null);
        setIsConverting(needsConversion);

        try {
            const source = needsConversion
                ? await convertHeicPhoto(file, controller.signal)
                : file;
            const image = await createImageBitmap(source);

            if (!controller.signal.aborted) {
                setPhoto(scanPhotoOf(image, ratio));
            }
        } catch {
            if (!controller.signal.aborted) {
                setPickError(t('Não foi possível ler esta foto.'));
            }
        } finally {
            if (!controller.signal.aborted) {
                setIsConverting(false);
            }
        }
    }

    async function save(thenAdvance: boolean) {
        if (photo === null) {
            return;
        }

        setIsSaving(true);
        setSaveError(null);

        let blob: Blob;

        try {
            blob = await warpSpineImage(photo.pixels, photo.quad, ratio);
        } catch {
            setIsSaving(false);
            setSaveError(t('Não foi possível ler esta foto.'));

            return;
        }

        const file = new File([blob], UPLOAD_FILE_NAME, {
            type: SPINE_IMAGE_TYPE,
        });

        router.post(
            store(book.id).url,
            { image: file },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    if (thenAdvance && queue?.hasNext) {
                        queue.advance();

                        return;
                    }

                    onClose();
                },
                onError: (errors) => {
                    setIsSaving(false);
                    setSaveError(
                        errors.image ?? t('Não foi possível salvar a lombada.'),
                    );
                },
            },
        );
    }

    const hasNext = queue?.hasNext ?? false;

    return (
        <Dialog
            title={t('Escanear lombada')}
            onClose={onClose}
            isDirty={photo !== null}
            scrollable
            footer={
                photo !== null && (
                    <>
                        <Button
                            variant="text"
                            onClick={() => setPhoto(null)}
                            disabled={isSaving}
                        >
                            {t('Voltar')}
                        </Button>
                        {hasNext && (
                            <Button
                                variant="text"
                                onClick={() => queue?.advance()}
                                disabled={isSaving}
                            >
                                {t('Pular')}
                            </Button>
                        )}
                        <Button
                            variant={hasNext ? 'secondary' : 'primary'}
                            onClick={() => save(false)}
                            disabled={isSaving || !canSave}
                        >
                            {t('Salvar e fechar')}
                        </Button>
                        {hasNext && (
                            <Button
                                onClick={() => save(true)}
                                disabled={isSaving || !canSave}
                            >
                                {t('Salvar e escanear o próximo')}
                            </Button>
                        )}
                    </>
                )
            }
        >
            {queue !== null && (
                <p className="text-caption font-semibold text-muted">
                    {t(':position de :total', {
                        position: number(queue.position),
                        total: number(queue.total),
                    })}
                </p>
            )}
            <p className="text-body font-semibold">{book.title}</p>
            {photo === null ? (
                <SpinePhotoPicker
                    onPick={pickPhoto}
                    isConverting={isConverting}
                    error={pickError}
                />
            ) : (
                <>
                    <p className="text-caption text-secondary">
                        {t('Arraste os 4 cantos até os cantos da lombada.')}
                    </p>
                    <ScanEditor photo={photo} onChange={setPhoto} />
                    {!canSave && (
                        <p
                            role="alert"
                            className="text-caption font-semibold text-danger"
                        >
                            {t(
                                'Ajuste os cantos: eles precisam formar um quadrilátero convexo, no sentido horário, com ao menos 1% da foto.',
                            )}
                        </p>
                    )}
                    <SpinePreview book={book} spineUrl={previewUrl} />
                    {saveError !== null && (
                        <p
                            role="alert"
                            className="text-caption font-semibold text-danger"
                        >
                            {saveError}
                        </p>
                    )}
                </>
            )}
        </Dialog>
    );
}
