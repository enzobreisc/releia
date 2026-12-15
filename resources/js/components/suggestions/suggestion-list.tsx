import type { RequestOptions } from '@/hooks/use-suggestion-requests';
import type {
    Dismissal,
    SuggestionDismissals,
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
    suggestions,
    dismissals,
    isDisabled,
    options,
}: {
    suggestions: Suggestion[];
    dismissals: SuggestionDismissals;
    isDisabled: boolean;
    options: RequestOptions;
}) {
    return (
        <div className="flex max-w-3xl flex-col divide-y">
            {entriesOf(suggestions, dismissals.dismissal).map(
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
                            disabled={isDisabled}
                            options={options}
                            onDismiss={() =>
                                dismissals.dismiss(suggestion, index)
                            }
                        />
                    ),
            )}
        </div>
    );
}
