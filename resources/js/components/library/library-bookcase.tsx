import { Bookcase } from '@/components/bookcase';
import { ShelfNameDialog } from '@/components/bookcase/shelf-name-dialog';
import { cardClass } from '@/components/card';
import { Button } from '@/components/form';
import { MenuItem, MoreMenu } from '@/components/menu';
import type { useBookcaseEditing } from '@/hooks/use-bookcase-editing';
import { useTranslation } from '@/hooks/use-translation';
import { buildSections } from '@/lib/shelf/sections';
import type { ShelfSection } from '@/lib/shelf/sections';
import type { BookcaseShelf, LibraryBook, SpineBook } from '@/types';

export type BookcaseEditing = ReturnType<typeof useBookcaseEditing>;

export function BookcaseActions({
    editing,
    onScanSpines,
}: {
    editing: BookcaseEditing;
    onScanSpines: () => void;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Button variant="secondary" onClick={onScanSpines}>
                {t('Escanear lombadas')}
            </Button>
            <Button variant="secondary" onClick={editing.addShelf}>
                {t('Nova prateleira')}
            </Button>
        </>
    );
}

export function LibraryBookcase({
    books,
    shelves,
    editing,
    onScan,
}: {
    books: LibraryBook[];
    shelves: BookcaseShelf[];
    editing: BookcaseEditing;
    onScan: (book: SpineBook) => void;
}) {
    const { t } = useTranslation();
    const sections = buildSections(books, shelves);

    function renderActions(section: ShelfSection) {
        if (section.shelfId === null) {
            return null;
        }

        return (
            <MoreMenu label={t('Ações da prateleira')}>
                {(close) => (
                    <>
                        <MenuItem
                            onClick={() => {
                                close();
                                editing.renameShelf(section);
                            }}
                        >
                            {t('Renomear')}
                        </MenuItem>
                        <MenuItem
                            danger
                            onClick={() => {
                                close();
                                editing.removeShelf(section);
                            }}
                        >
                            {t('Excluir prateleira')}
                        </MenuItem>
                    </>
                )}
            </MoreMenu>
        );
    }

    return (
        <div className="flex flex-col gap-5">
            {shelves.length === 0 && (
                <div className={cardClass('flex flex-col gap-1 px-6 py-5')}>
                    <p className="text-body font-extrabold">
                        {t('Monte a estante do seu jeito')}
                    </p>
                    <p className="text-caption font-medium text-secondary">
                        {t('Crie prateleiras e arraste os livros para elas.')}
                    </p>
                </div>
            )}
            <Bookcase
                sections={sections}
                onMove={editing.moveBook}
                onTogglePosture={editing.toggleBookPosture}
                onScan={onScan}
                renderActions={renderActions}
            />
            {editing.nameDialog && (
                <ShelfNameDialog
                    shelf={editing.nameDialog.shelf}
                    onClose={editing.closeNameDialog}
                />
            )}
        </div>
    );
}
