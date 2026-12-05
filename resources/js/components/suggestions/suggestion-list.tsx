import type { RequestOptions } from '@/hooks/use-suggestion-requests';
import type {
    Dismissal,
    SuggestionDismissals,
    SuggestionSection,
} from '@/hooks/use-suggestion-dismissals';
import type { Suggestion } from '@/types';
import { DismissedSuggestion } from './dismissed-suggestion';
import { SuggestionRow } from './suggestion-row';

type ListEntry = {
    suggestion: Suggestion;
    index: number;
    isDismissed: boolean;
};

/** The dismissed row keeps its place in the list until the notice ends. */
function entriesOf(
    suggestions: Suggestion[],
    dismissal: Dismissal | null,
): ListEntry[] {
    const entries = suggestions.map((suggestion, index) => ({
        suggestion,
        index,
        isDismissed: false,
    }));

    if (dismissal === null) {
        return entries;
    }

    return [
        ...entries.slice(0, dismissal.index),
        {
            suggestion: dismissal.suggestion,
            index: dismissal.index,
            isDismissed: true,
        },
        ...entries.slice(dismissal.index),
    ];
}

export function SuggestionList({
    section,
    suggestions,
    dismissals,
    isDisabled,
    options,
}: {
    section: SuggestionSection;
    suggestions: Suggestion[];
    dismissals: SuggestionDismissals;
    isDisabled: boolean;
    options: RequestOptions;
}) {
    const dismissal =
        dismissals.dismissal?.section === section ? dismissals.dismissal : null;

    return (
        <div className="flex flex-col divide-y">
            {entriesOf(suggestions, dismissal).map(
                ({ suggestion, index, isDismissed }) =>
                    isDismissed ? (
                        <DismissedSuggestion
                            key={`dismissed-${suggestion.id}`}
                            title={suggestion.title}
                            onUndo={dismissals.undo}
                        />
                    ) : (
                        <SuggestionRow
                            key={suggestion.id}
                            suggestion={suggestion}
                            section={section}
                            disabled={isDisabled}
                            options={options}
                            onDismiss={() =>
                                dismissals.dismiss(suggestion, {
                                    section,
                                    index,
                                })
                            }
                        />
                    ),
            )}
        </div>
    );
}
