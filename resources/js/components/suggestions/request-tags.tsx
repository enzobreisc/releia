import { Chip } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { RequestFilters } from '@/types';

type Tag = { key: string; label: string };

export function RequestTags({ filters }: { filters: RequestFilters }) {
    const { t, number } = useTranslation();
    const tags = tagsOf(filters, { t, number });

    return (
        <div className="flex flex-wrap items-center gap-2">
            <p className="text-caption font-bold text-secondary">
                {t('Entendi:')}
            </p>
            {tags.map((tag) => (
                <Chip key={tag.key} tone="accent">
                    {tag.label}
                </Chip>
            ))}
        </div>
    );
}

function tagsOf(
    filters: RequestFilters,
    { t, number }: Pick<ReturnType<typeof useTranslation>, 't' | 'number'>,
): Tag[] {
    const authorTags = filters.authors.map((name) => ({
        key: `author-${name}`,
        label: t('Autor: :name', { name }),
    }));
    const excludedTags = filters.excludedAuthors.map((name) => ({
        key: `excluded-${name}`,
        label: t('Sem: :name', { name }),
    }));
    const isGeneric = authorTags.length === 0 && excludedTags.length === 0;
    const genericTags: Tag[] = isGeneric
        ? [{ key: 'any-author', label: t('Qualquer autor') }]
        : [];
    const pageTags: Tag[] =
        filters.maxPages === null
            ? []
            : [
                  {
                      key: 'max-pages',
                      label: t('Até :count páginas', {
                          count: number(filters.maxPages),
                      }),
                  },
              ];

    return [...genericTags, ...authorTags, ...excludedTags, ...pageTags];
}
