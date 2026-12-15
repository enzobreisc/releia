import { router } from '@inertiajs/react';
import type { InertiaFormProps } from '@inertiajs/react';
import { Button, Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { destroy } from '@/routes/settings/google-books-key';
import type { GoogleBooksKeyStatus } from './types';

export function GoogleBooksKeyForm({
    form,
    status,
}: {
    form: InertiaFormProps<{ google_books_key: string }>;
    status: GoogleBooksKeyStatus;
}) {
    const { t } = useTranslation();
    const isSaved = status.saved_ending !== null;

    return (
        <div className="flex flex-col gap-2">
            <Field
                label={t('Chave do Google Books')}
                error={form.errors.google_books_key}
            >
                <Input
                    name="google_books_key"
                    type="password"
                    autoComplete="off"
                    value={form.data.google_books_key}
                    onChange={(event) => {
                        form.setData('google_books_key', event.target.value);
                        form.clearErrors('google_books_key');
                    }}
                    placeholder={t('Cole a chave aqui')}
                />
            </Field>

            <KeyStatus status={status} />

            {isSaved && (
                <div className="flex gap-2">
                    <Button
                        variant="danger"
                        onClick={() =>
                            router.delete(destroy.url(), {
                                preserveScroll: true,
                            })
                        }
                    >
                        {t('Remover')}
                    </Button>
                </div>
            )}
        </div>
    );
}

function KeyStatus({ status }: { status: GoogleBooksKeyStatus }) {
    const { t } = useTranslation();
    const message = () => {
        if (status.saved_ending !== null) {
            return t('Chave salva, terminada em :ending.', {
                ending: status.saved_ending,
            });
        }

        if (status.has_environment_key) {
            return t('Usando a chave configurada no ambiente.');
        }

        return t(
            'Sem chave, o Google Books usa uma cota compartilhada e costuma falhar.',
        );
    };

    return (
        <p role="status" className="text-caption text-muted">
            {message()}
        </p>
    );
}
