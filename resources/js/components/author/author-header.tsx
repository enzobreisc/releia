import { AuthorAvatar } from '@/components/author-avatar';
import { DisplayTitle } from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';

export function AuthorHeader({
    name,
    photoUrl,
    bookCount,
    pagesRead,
}: {
    name: string;
    photoUrl: string | null;
    bookCount: number;
    pagesRead: number;
}) {
    const { t, plural } = useTranslation();

    return (
        <header className="flex flex-wrap items-end gap-8">
            <AuthorAvatar
                name={name}
                photoUrl={photoUrl}
                className="size-30 font-display text-display"
            />
            <div className="flex min-w-0 flex-col gap-2">
                <DisplayTitle>{name}</DisplayTitle>
                <p className="text-body font-medium text-muted">
                    {t(':books na biblioteca · :pages', {
                        books: plural(bookCount, 'livro', 'livros'),
                        pages: plural(
                            pagesRead,
                            'página lida',
                            'páginas lidas',
                        ),
                    })}
                </p>
            </div>
        </header>
    );
}
