import { useTranslation } from '@/hooks/use-translation';
import type { ReadingProgress } from '@/types';

export function PlannedPanel({
    number,
    progress,
    queuePosition,
}: {
    number: number;
    progress: ReadingProgress | null;
    queuePosition: number | null;
}) {
    const { t, plural, ordinal, number: formatNumber } = useTranslation();
    const paceLine =
        progress?.pages && progress.pace
            ? t(
                  'No seu ritmo (:pace págs/dia), :pages páginas levam ~:duration.',
                  {
                      pace: formatNumber(Math.round(progress.pace)),
                      pages: formatNumber(progress.pages),
                      duration: plural(
                          Math.ceil(
                              (progress.pages - progress.current_page) /
                                  progress.pace,
                          ),
                          'dia',
                          'dias',
                      ),
                  },
              )
            : null;
    const queueLine =
        queuePosition !== null
            ? t('Está em :position na fila.', {
                  position: ordinal(queuePosition),
              })
            : t('Fora da fila.');
    const resumeLine =
        progress && progress.current_page > 0
            ? t('Parou na p. :page; ao começar, continua dela.', {
                  page: formatNumber(progress.current_page),
              })
            : null;

    return (
        <section className="flex flex-col gap-1.5 rounded-md border border-dashed border-strong p-6">
            <p className="text-body font-bold">
                {number > 1 ? t('Releitura planejada') : t('Ainda não começou')}
            </p>
            <p className="text-caption font-medium text-muted">
                {[paceLine, queueLine, resumeLine].filter(Boolean).join(' ')}
            </p>
        </section>
    );
}
