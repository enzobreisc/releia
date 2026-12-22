import { Button, Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { ScanNextLink } from './scan-next-link';
import { StatusChoice } from './status-choice';
import { useScannedBookForm } from './use-scanned-book-form';

export function UnknownPhase({ isbn }: { isbn: string }) {
    const { t } = useTranslation();
    const { form, chooseStatus, submit } = useScannedBookForm(null, isbn);

    return (
        <form
            onSubmit={submit}
            noValidate
            className="flex flex-1 flex-col gap-5"
        >
            <div className="flex flex-col gap-1">
                <strong className="text-title">
                    {t('Não achei esse código')}
                </strong>
                <span className="text-body text-secondary">
                    {t(
                        'Nenhuma das fontes conhece :isbn. Preencha o básico e complete depois.',
                        { isbn },
                    )}
                </span>
            </div>

            <Field label={t('Título')} error={form.errors.title}>
                <Input
                    value={form.data.title}
                    onChange={(event) =>
                        form.setData('title', event.target.value)
                    }
                    className="h-12"
                />
            </Field>
            <Field label={t('Autor')} error={form.errors.authors}>
                <Input
                    value={form.data.authors}
                    onChange={(event) =>
                        form.setData('authors', event.target.value)
                    }
                    className="h-12"
                />
            </Field>
            <Field label={t('Páginas')} error={form.errors.pages}>
                <Input
                    value={form.data.pages}
                    inputMode="numeric"
                    placeholder={t('Opcional')}
                    onChange={(event) =>
                        form.setData('pages', event.target.value)
                    }
                    className="h-12"
                />
            </Field>

            <StatusChoice value={form.data.status} onChange={chooseStatus} />

            <div className="mt-auto flex flex-col gap-1">
                <Button
                    type="submit"
                    variant="secondary"
                    size="lg"
                    disabled={form.processing}
                >
                    {t('Adicionar assim mesmo')}
                </Button>
                <ScanNextLink variant="text" label={t('Tentar outro código')} />
            </div>
        </form>
    );
}
