import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import {
    LabelChip,
    PriorityBadge,
    StatusBadge,
} from '@/components/ticket-badges';

describe('badges de ticket', () => {
    it('affiche toujours le libellé, pas seulement une couleur', () => {
        render(<StatusBadge value="in_progress" label="En cours" />);

        expect(screen.getByText('En cours')).toBeTruthy();
    });

    it('retombe sur un style neutre pour un statut inconnu', () => {
        render(<StatusBadge value="inconnu" label="Étrange" />);

        const badge = screen.getByText('Étrange');

        expect(badge.className).toContain('bg-[#e8ebf0]');
    });

    it('distingue les priorités par leur style', () => {
        render(
            <>
                <PriorityBadge value="urgent" label="Urgente" />
                <PriorityBadge value="low" label="Basse" />
            </>,
        );

        expect(screen.getByText('Urgente').className).not.toBe(
            screen.getByText('Basse').className,
        );
    });

    it('montre le nom de l’étiquette avec sa pastille de couleur', () => {
        const { container } = render(
            <LabelChip label={{ id: 1, name: 'Bogue', color: '#b42318' }} />,
        );

        expect(screen.getByText('Bogue')).toBeTruthy();
        expect(
            container
                .querySelector('[aria-hidden="true"]')
                ?.getAttribute('style'),
        ).toContain('background-color');
    });
});
