import { useId } from 'react';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { ProfileEditor } from '@/hooks/use-profile-form';
import type { Option } from '@/types';
import { GoalFields } from './goal-fields';
import { GoogleBooksKeyForm } from './google-books-key-form';
import { LocaleField } from './locale-field';
import { PinnedSection } from './pinned-section';
import { ReaderFields } from './reader-fields';
import { SettingsGroup } from './settings-group';
import type { GoogleBooksKeyStatus, PinnedBook, PinOption } from './types';

export function ProfileSettings({
    editor,
    locales,
    googleBooksKey,
    pinned,
    pinOptions,
    pinLimit,
}: {
    editor: ProfileEditor;
    locales: Option[];
    googleBooksKey: GoogleBooksKeyStatus;
    pinned: PinnedBook[];
    pinOptions: PinOption[];
    pinLimit: number;
}) {
    const { t } = useTranslation();
    const formId = useId();
    const { form, save } = editor;

    return (
        <div className="flex flex-col gap-8">
            <form
                id={formId}
                onSubmit={save}
                noValidate
                className="flex flex-col gap-8"
            >
                <ReaderFields form={form} />
                <GoalFields editor={editor} />
                <LocaleField form={form} locales={locales} />
            </form>

            <SettingsGroup label={t('Google Books')}>
                <GoogleBooksKeyForm status={googleBooksKey} />
            </SettingsGroup>

            <PinnedSection
                pinned={pinned}
                options={pinOptions}
                limit={pinLimit}
            />

            <div className="flex flex-wrap gap-3 border-t border-border pt-6">
                <Button
                    type="submit"
                    form={formId}
                    size="lg"
                    disabled={form.processing}
                >
                    {t('Salvar')}
                </Button>
                <Button
                    variant="secondary"
                    size="lg"
                    disabled={!form.isDirty}
                    onClick={() => form.resetAndClearErrors()}
                >
                    {t('Cancelar')}
                </Button>
            </div>
        </div>
    );
}
