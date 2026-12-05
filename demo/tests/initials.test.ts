import { describe, expect, it } from 'vite-plus/test';
import { initialsOf } from '@/lib/initials';

describe('initialsOf', () => {
    it.each([
        ['Machado de Assis', 'MA'],
        ['J. R. R. Tolkien', 'JT'],
        ['Plato', 'P'],
        ['Clarice Lispector', 'CL'],
        ['Ana da Silva e Souza', 'AS'],
        ['machado DE assis', 'MA'],
        ['  Ítalo   Calvino ', 'ÍC'],
        ['de', 'D'],
        ['', ''],
    ])('gives the initials of %j as %j', (name, initials) => {
        expect(initialsOf(name)).toBe(initials);
    });
});
