import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import { Button, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { focusField } from '@/lib/focus-field';
import { amazonCover } from '@/routes/books';

/**
 * The caller decides what to do with the image: the cover is downloaded only when the book is saved.
 */
export function AmazonCoverField({
    onFound,
}: {
    onFound: (coverUrl: string) => void;
}) {
    const { t } = useTranslation();
    const [link, setLink] = useState('');
    const [loading, setLoading] = useState(false);
    const [message, setMessage] = useState<{ ok: boolean; text: string }>();

    async function search() {
        if (loading) {
            return;
        }

        if (link.trim() === '') {
            setMessage({
                ok: false,
                text: t(
                    'Cole o link da página do produto na Amazon (o que tem /dp/ no endereço).',
                ),
            });
            focusField('url');

            return;
        }

        setLoading(true);
        setMessage(undefined);

        try {
            const response = await fetch(
                amazonCover.url({ query: { url: link.trim() } }),
                { headers: { Accept: 'application/json' } },
            );
            const body = (await response.json()) as {
                cover_url?: string;
                message?: string;
            };

            if (response.ok && body.cover_url) {
                onFound(body.cover_url);
                setMessage({ ok: true, text: t('Capa encontrada.') });
            } else {
                setMessage({
                    ok: false,
                    text: body.message ?? t('Não foi possível buscar a capa.'),
                });
            }
        } catch {
            setMessage({
                ok: false,
                text: t('Sem conexão para buscar a capa.'),
            });
        } finally {
            setLoading(false);
        }
    }

    function onKeyDown(event: KeyboardEvent<HTMLInputElement>) {
        if (event.key === 'Enter') {
            // Inside a form, Enter would save the book.
            event.preventDefault();
            void search();
        }
    }

    return (
        <div className="flex flex-col gap-1.5 text-caption font-bold text-muted">
            <label htmlFor="amazon-cover-link">
                {t('Capa pelo link da Amazon')}
            </label>
            <div className="flex gap-2">
                <Input
                    id="amazon-cover-link"
                    name="url"
                    type="url"
                    value={link}
                    placeholder="https://www.amazon.com.br/dp/…"
                    onChange={(event) => {
                        setLink(event.target.value);
                        setMessage(undefined);
                    }}
                    onKeyDown={onKeyDown}
                    className="min-w-0 flex-1"
                />
                <Button
                    variant="secondary"
                    disabled={loading}
                    onClick={() => void search()}
                >
                    {loading ? t('buscando…') : t('buscar capa')}
                </Button>
            </div>
            {message && (
                <span
                    role="status"
                    className={message.ok ? 'text-accent' : 'text-danger'}
                >
                    {message.text}
                </span>
            )}
        </div>
    );
}
