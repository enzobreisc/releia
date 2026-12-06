import { Dialog, DialogCancelButton } from '@/components/dialog';
import { Button } from '@/components/form';
import { ReaderFields } from '@/components/profile/reader-fields';
import type { Reader } from '@/components/profile/types';
import { useReaderForm } from '@/hooks/use-reader-form';
import { useTranslation } from '@/hooks/use-translation';

const EDIT_PROFILE_FORM_ID = 'edit-profile-form';

export function EditProfileDialog({
    reader,
    onClose,
}: {
    reader: Reader;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const { form, save } = useReaderForm(reader, onClose);

    return (
        <Dialog
            title={t('Editar perfil')}
            onClose={onClose}
            isDirty={form.isDirty}
            footer={
                <>
                    <DialogCancelButton />
                    <Button
                        type="submit"
                        form={EDIT_PROFILE_FORM_ID}
                        autoFocus
                        disabled={form.processing}
                    >
                        {t('Salvar')}
                    </Button>
                </>
            }
        >
            <form
                id={EDIT_PROFILE_FORM_ID}
                onSubmit={save}
                noValidate
                className="flex flex-col gap-4"
            >
                <ReaderFields form={form} />
            </form>
        </Dialog>
    );
}
