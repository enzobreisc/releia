import { describe, expect, it } from 'vite-plus/test';
import { coverBackground, coverHue } from '@/lib/cover-tone';

const TITLES = [
    'Torto Arado',
    'Dom Casmurro',
    'Memórias Póstumas de Brás Cubas',
    'Ensaio sobre a cegueira',
    'Histórias Extraordinárias',
    'Quem Tem Medo do Feminismo Negro?',
    'Duna',
    'Sapiens',
    'Clean Code',
    'O Hobbit',
];

describe('cover tone', () => {
    it('gives the same hue for the same title every time', () => {
        for (const title of TITLES) {
            expect(coverHue(title)).toBe(coverHue(title));
        }
    });

    it('keeps every title within the eight cover tones', () => {
        const hues = new Set(
            Array.from({ length: 500 }, (_, index) =>
                coverHue(`Livro ${index}`),
            ),
        );

        expect(hues.size).toBe(8);
    });

    it('builds the cover gradient from the hue of the title', () => {
        expect(coverBackground('Duna')).toBe(
            `linear-gradient(160deg, hsl(${coverHue('Duna')} 45% 32%), hsl(${coverHue('Duna')} 50% 14%))`,
        );
    });
});
