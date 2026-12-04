import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { Saved } from './types';

export function DonePhase({
    saved,
    onClose,
}: {
    saved: Saved;
    onClose: () => void;
}) {
    const { t } = useTranslation();

    return (
        <section
            aria-label={t('Sessão salva')}
            className="flex flex-1 flex-col items-start gap-2.5"
        >
            <span className="section-label text-link">{t('Terminou!')}</span>
            <span className="font-display text-display leading-none font-extrabold">
                {t(':pages págs hoje', { pages: saved.pages })}
            </span>
            <span className="text-caption text-secondary in-data-mobile:text-body">
                {saved.minutes !== null &&
                    `${t('em :minutes min', { minutes: saved.minutes })} · `}
                {t('agora na p. :page', { page: saved.page_to })}
            </span>
            <span className="text-label text-accent">
                {saved.hash} · {saved.title}
            </span>
            <span className="text-caption font-semibold text-muted in-data-mobile:text-body">
                {t('a data é hoje; ajuste no app se precisar')}
            </span>
            <Button
                variant="secondary"
                size="lg"
                autoFocus
                onClick={onClose}
                className="mt-auto self-stretch"
            >
                {t('Fechar')}
            </Button>
        </section>
    );
}
