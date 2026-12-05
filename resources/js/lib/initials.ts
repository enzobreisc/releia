const NAME_PARTICLES = new Set(['de', 'da', 'do', 'das', 'dos', 'e']);

function significantWordsOf(name: string): string[] {
    const words = name.split(/\s+/).filter(Boolean);
    const withoutParticles = words.filter(
        (word) => !NAME_PARTICLES.has(word.toLowerCase()),
    );

    return withoutParticles.length > 0 ? withoutParticles : words;
}

export function initialsOf(name: string): string {
    const words = significantWordsOf(name);
    const first = words[0];
    const last = words[words.length - 1];

    if (first === undefined || last === undefined) {
        return '';
    }

    const lastInitial = words.length > 1 ? last.charAt(0) : '';

    return (first.charAt(0) + lastInitial).toUpperCase();
}
