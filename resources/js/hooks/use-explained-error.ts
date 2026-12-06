import { useState } from 'react';
import { focusField } from '@/lib/focus-field';

/** A message a click put at a field; editing the field clears it. */
export function useExplainedError() {
    const [message, setMessage] = useState<string>();

    function explain(field: string, text: string) {
        setMessage(text);
        focusField(field);
    }

    return {
        message,
        explain,
        clear: () => setMessage(undefined),
    };
}
