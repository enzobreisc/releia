import { OtherWorksBody } from '@/components/author/other-works-body';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { useAuthorWorks } from '@/hooks/use-author-works';

export function OtherWorksSection({
    authorId,
    name,
}: {
    authorId: number;
    name: string;
}) {
    const { t, number } = useTranslation();
    const { works, hasFailed } = useAuthorWorks(authorId);

    return (
        <section className="flex flex-col gap-4">
            <div className="flex flex-col gap-1">
                <SectionTitle>
                    {works?.verified && works.items.length > 0
                        ? t('Ainda não lidos · :count', {
                              count: number(works.items.length),
                          })
                        : t('Ainda não lidos')}
                </SectionTitle>
                <p className="text-caption text-muted">
                    {t('Um clique coloca na lista Quero ler')}
                </p>
            </div>
            <OtherWorksBody works={works} hasFailed={hasFailed} name={name} />
        </section>
    );
}
