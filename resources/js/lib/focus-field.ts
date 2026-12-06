/** Moves focus to the field a save problem refers to; inputs are found by their `name`. */
export function focusField(name: string): void {
    document.querySelector<HTMLElement>(`[name="${name}"]`)?.focus();
}
