export type Debouncer = {
    schedule: (action: () => void) => void;
    cancel: () => void;
};

export function createDebouncer(delayMs: number): Debouncer {
    let timer: ReturnType<typeof setTimeout> | undefined;

    return {
        schedule(action) {
            clearTimeout(timer);
            timer = setTimeout(action, delayMs);
        },
        cancel() {
            clearTimeout(timer);
            timer = undefined;
        },
    };
}
