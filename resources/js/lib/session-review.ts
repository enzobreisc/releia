import type { useTranslation } from '@/hooks/use-translation';
import type { SessionReviewReason } from '@/lib/session';

export type SessionAdjustments = {
    minutes: number;
    pages_read: number;
};

type Translate = ReturnType<typeof useTranslation>['t'];

export function reviewMessage(
    t: Translate,
    reason: SessionReviewReason,
    params: { hours: number; pages: number; minutes: number },
): string {
    return reason === 'too_long'
        ? t(
              'Esta sessão passou de :hours h. Esqueceu o cronômetro ligado? Confira o tempo antes de salvar.',
              { hours: params.hours },
          )
        : t(
              'Foram :pages páginas em :minutes min, mais rápido do que você costuma ler. Pulou alguma parte? Informe quantas páginas leu de fato.',
              { pages: params.pages, minutes: params.minutes },
          );
}
