import { Field, Input, Textarea } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { ProfileEditor } from '@/hooks/use-profile-form';
import { NAME_MAX_LENGTH } from '@/lib/input-limits';
import { SettingsGroup } from './settings-group';

const BIO_MAX_LENGTH = 160;

export function ReaderFields({ form }: { form: ProfileEditor['form'] }) {
    const { t } = useTranslation();

    return (
        <SettingsGroup label={t('Perfil')}>
            <Field label={t('Nome')} error={form.errors.name}>
                <Input
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    maxLength={NAME_MAX_LENGTH}
                />
            </Field>
            <Field label={t('Sobre você')} error={form.errors.bio}>
                <Textarea
                    rows={3}
                    value={form.data.bio}
                    onChange={(event) =>
                        form.setData('bio', event.target.value)
                    }
                    maxLength={BIO_MAX_LENGTH}
                    placeholder={t('O que você gosta de ler')}
                    className="min-h-0"
                />
            </Field>
        </SettingsGroup>
    );
}
