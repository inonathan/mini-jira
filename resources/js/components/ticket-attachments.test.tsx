import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import type { AttachmentData } from '@/components/ticket-attachments';
import TicketAttachments from '@/components/ticket-attachments';

vi.mock('@inertiajs/react', async () => {
    const { makeForm } = await import('@/test/inertia');

    return { Form: makeForm(), router: { delete: vi.fn() } };
});

vi.mock('@/routes/teams/projects/tickets/attachments', async () => {
    const { fakeRoute } = await import('@/test/inertia');

    return {
        store: fakeRoute('/fichiers'),
        show: fakeRoute('/fichiers'),
        destroy: fakeRoute('/fichiers/retirer'),
    };
});

const args = { team: 'atelier', project: 'WEB', ticket: 7 };

function attachment(overrides: Partial<AttachmentData> = {}): AttachmentData {
    return {
        id: 4,
        name: 'plan.pdf',
        size: 2048,
        uploader: 'Camille Dupont',
        at: '12 déc. 2026',
        can_delete: false,
        ...overrides,
    };
}

describe('pièces jointes d’un ticket', () => {
    it('affiche un message quand il n’y a aucun fichier', () => {
        render(<TicketAttachments args={args} attachments={[]} canAttach />);

        expect(screen.getByText('Pièces jointes (0)')).toBeTruthy();
        expect(screen.getByText('Aucun fichier joint.')).toBeTruthy();
    });

    it('lie chaque fichier à son téléchargement', () => {
        render(
            <TicketAttachments
                args={args}
                attachments={[attachment()]}
                canAttach
            />,
        );

        expect(
            screen.getByRole('link', { name: 'plan.pdf' }).getAttribute('href'),
        ).toBe('/fichiers/4');
    });

    it.each([
        [500, '500 o'],
        [2048, '2 Ko'],
        [1572864, '1,5 Mo'],
    ])('écrit %i octets « %s »', (size, expected) => {
        render(
            <TicketAttachments
                args={args}
                attachments={[attachment({ size })]}
                canAttach
            />,
        );

        expect(screen.getByText(new RegExp(expected))).toBeTruthy();
    });

    it('ne propose Retirer que si le droit existe', () => {
        render(
            <TicketAttachments
                args={args}
                attachments={[
                    attachment({ id: 1, can_delete: true }),
                    attachment({ id: 2, name: 'autre.pdf' }),
                ]}
                canAttach
            />,
        );

        expect(screen.getAllByRole('button', { name: 'Retirer' })).toHaveLength(
            1,
        );
    });

    it('limite le sélecteur aux types autorisés et le rend obligatoire', () => {
        render(<TicketAttachments args={args} attachments={[]} canAttach />);

        const input = screen.getByLabelText('Fichier à joindre');
        const accept = input.getAttribute('accept') ?? '';

        expect(input.hasAttribute('required')).toBe(true);
        expect(accept).toContain('.pdf');
        expect(accept).not.toContain('.svg');
        expect(accept).not.toContain('.html');
        expect(accept).not.toContain('.exe');
    });

    it('cache le formulaire d’envoi sur un projet archivé', () => {
        render(
            <TicketAttachments
                args={args}
                attachments={[]}
                canAttach={false}
            />,
        );

        expect(screen.queryByLabelText('Fichier à joindre')).toBeNull();
        expect(screen.queryByRole('button', { name: 'Joindre' })).toBeNull();
    });
});
