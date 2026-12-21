import { Link } from '@inertiajs/react';
import { SampleLibraryButton } from '@/components/home/sample-library-button';
import { SectionTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { create as addBook } from '@/routes/books';
import { index as libraryIndex } from '@/routes/library';
import { index as statsIndex } from '@/routes/stats';

export function WelcomePanel() {
    const { t } = useTranslation();

    const steps = [
        {
            title: t('Adicione seu primeiro livro'),
            description: t('Busque pelo ISBN ou pelo título.'),
            href: addBook.url(),
        },
        {
            title: t('Registre uma leitura'),
            description: t('Abra o livro e anote as páginas que leu.'),
            href: libraryIndex.url(),
        },
        {
            title: t('Veja suas estatísticas'),
            description: t('Ritmo, metas e o calendário do ano.'),
            href: statsIndex.url(),
        },
    ];

    return (
        <section className="flex flex-col gap-6 border-t border-border pt-9">
            <div className="flex flex-col gap-2">
                <SectionTitle>{t('Bem-vindo ao Releia')}</SectionTitle>
                <p className="max-w-prose text-body text-muted">
                    {t(
                        'O Releia cataloga os livros que você lê e transforma suas leituras em estatísticas, notas e sugestões.',
                    )}
                </p>
            </div>

            <ol className="grid grid-cols-1 gap-4 md:grid-cols-3">
                {steps.map((step, index) => (
                    <li key={step.href}>
                        <Link
                            href={step.href}
                            className="flex h-full flex-col gap-1.5 rounded-lg p-4 inset-ring inset-ring-strong hover:bg-elevated"
                        >
                            <span className="section-label">{index + 1}</span>
                            <span className="text-body font-semibold">
                                {step.title}
                            </span>
                            <span className="text-caption text-muted">
                                {step.description}
                            </span>
                        </Link>
                    </li>
                ))}
            </ol>

            <SampleLibraryButton />
        </section>
    );
}
