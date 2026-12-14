import type { DragEvent } from 'react';
import { useRef, useState } from 'react';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export const SPINE_PHOTO_ACCEPT = 'image/jpeg,image/png,image/webp';

export function SpinePhotoPicker({
    onPick,
    error,
}: {
    onPick: (file: File) => void;
    error: string | null;
}) {
    const { t } = useTranslation();
    const inputRef = useRef<HTMLInputElement>(null);
    const [isOver, setIsOver] = useState(false);

    function pickFirst(files: FileList | null | undefined) {
        const file = files?.[0];

        if (file !== undefined) {
            onPick(file);
        }
    }

    function handleDragOver(event: DragEvent<HTMLElement>) {
        event.preventDefault();
        setIsOver(true);
    }

    function handleDrop(event: DragEvent<HTMLElement>) {
        event.preventDefault();
        setIsOver(false);
        pickFirst(event.dataTransfer.files);
    }

    return (
        <div className="flex flex-col gap-4">
            <p className="text-body text-secondary">
                {t('Escolha uma foto da lombada.')}
            </p>
            <div
                onDragOver={handleDragOver}
                onDragLeave={() => setIsOver(false)}
                onDrop={handleDrop}
                className={cn(
                    'flex flex-col items-center gap-3 rounded-md border border-dashed border-border px-6 py-10 text-center',
                    isOver && 'inset-ring-primary',
                )}
            >
                <Button
                    variant="secondary"
                    onClick={() => inputRef.current?.click()}
                >
                    {t('Escolher foto')}
                </Button>
                <p className="text-caption text-muted">
                    {t('Use uma foto em JPG, PNG ou WebP.')}
                </p>
                <input
                    ref={inputRef}
                    type="file"
                    accept={SPINE_PHOTO_ACCEPT}
                    className="sr-only"
                    onChange={(event) => {
                        pickFirst(event.target.files);
                        event.target.value = '';
                    }}
                />
            </div>
            {error !== null && (
                <p
                    role="alert"
                    className="text-caption font-semibold text-danger"
                >
                    {error}
                </p>
            )}
            <p className="text-caption text-muted">
                {t(
                    'Fotos do iPhone: escolha "Mais compatível" ao fotografar ou exporte como JPG.',
                )}
            </p>
        </div>
    );
}
