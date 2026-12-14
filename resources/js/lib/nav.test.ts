import { describe, expect, it } from 'vitest';
import { withProject } from '@/lib/nav';

describe('withProject', () => {
    it('ajoute le projet courant à l’adresse', () => {
        expect(withProject('/teams/produit/members', 'ATL')).toBe(
            '/teams/produit/members?project=ATL',
        );
    });

    it('garde les paramètres existants', () => {
        expect(withProject('/teams/produit?x=1', 'A B')).toBe(
            '/teams/produit?x=1&project=A%20B',
        );
    });

    it('laisse l’adresse telle quelle sans projet', () => {
        expect(withProject('/teams/produit', null)).toBe('/teams/produit');
        expect(withProject('/teams/produit', undefined)).toBe('/teams/produit');
    });
});
