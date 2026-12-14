import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { CropEditor } from '@/components/spine-scan/crop-editor';
import { SpinePhotoPicker } from '@/components/spine-scan/spine-photo-picker';
import { SpinePreview } from '@/components/spine-scan/spine-preview';
import { Button } from '@/components/form';
import { Dialog } from '@/components/dialog';
import type { SpineScanQueue } from '@/hooks/use-spine-scan';
import { useSpinePreview } from '@/hooks/use-spine-preview';
import type { SpinePhoto } from '@/hooks/use-spine-preview';
import { useTranslation } from '@/hooks/use-translation';
import { cropSpineImage, SPINE_IMAGE_TYPE } from '@/lib/spine-scan/crop';
import { convertHeicPhoto, isHeicPhoto } from '@/lib/spine-scan/heic';
import { cropRatioOf, framingFor } from '@/lib/spine-scan/framing';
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
    const [photo, setPhoto] = useState<SpinePhoto | null>(null);
    const [pickError, setPickError] = useState<string | null>(null);
    const [saveError, setSaveError] = useState<string | null>(null);
    const [isSaving, setIsSaving] = useState(false);
    const [isConverting, setIsConverting] = useState(false);
    const pickAbort = useRef<AbortController | null>(null);
    const ratio = standingRatio(book);
    const previewUrl = useSpinePreview(photo);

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
                setPhoto({ image, framing: framingFor(image, ratio) });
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
            blob = await cropSpineImage(photo.image, photo.framing);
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
                            disabled={isSaving}
                        >
                            {t('Salvar e fechar')}
                        </Button>
                        {hasNext && (
                            <Button
                                onClick={() => save(true)}
                                disabled={isSaving}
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
                        {t(
                            'Arraste a foto, ajuste a moldura e use o zoom para enquadrar a lombada.',
                        )}
                    </p>
                    <CropEditor
                        image={photo.image}
                        framing={photo.framing}
                        ratio={ratio}
                        onChange={(framing) => setPhoto({ ...photo, framing })}
                    />
                    <SpinePreview
                        book={book}
                        spineUrl={previewUrl}
                        spineRatio={cropRatioOf(photo.framing)}
                    />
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
