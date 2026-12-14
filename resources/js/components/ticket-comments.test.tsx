import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { CommentData } from '@/components/ticket-comments';
import TicketComments from '@/components/ticket-comments';

const { deleteRequest } = vi.hoisted(() => ({ deleteRequest: vi.fn() }));

vi.mock('@inertiajs/react', async () => {
    const { makeForm: form } = await import('@/test/inertia');

    return { Form: form(), router: { delete: deleteRequest } };
});

vi.mock('@/routes/teams/projects/tickets/comments', async () => {
    const { fakeRoute: route } = await import('@/test/inertia');

    return {
        store: route('/commentaires'),
        update: route('/commentaires/modifier'),
        destroy: route('/commentaires/supprimer'),
    };
});

const args = { team: 'atelier', project: 'WEB', ticket: 7 };
const members = [
    { id: 3, name: 'Alice Roy' },
    { id: 9, name: 'Théo Martin' },
];

function comment(overrides: Partial<CommentData> = {}): CommentData {
    return {
        id: 1,
        author: 'Camille Dupont',
        body: 'Bonjour',
        at: '12 déc. 2026',
        edited: false,
        can_edit: false,
        can_delete: false,
        ...overrides,
    };
}

function renderComments(
    comments: CommentData[],
    canComment = true,
): ReturnType<typeof render> {
    return render(
        <TicketComments
            args={args}
            comments={comments}
            members={members}
            canComment={canComment}
        />,
    );
}

beforeEach(() => {
    deleteRequest.mockClear();
});

describe('commentaires d’un ticket', () => {
    it('affiche le nombre de commentaires et un message quand il n’y en a pas', () => {
        renderComments([]);

        expect(screen.getByText('Commentaires (0)')).toBeTruthy();
        expect(
            screen.getByText('Aucun commentaire pour l’instant.'),
        ).toBeTruthy();
    });

    it('met les mentions en évidence sans montrer leur syntaxe interne', () => {
        renderComments([
            comment({ body: 'Voyez avec @[Alice Roy](3) svp, merci.' }),
        ]);

        expect(screen.getByText('@Alice Roy')).toBeTruthy();
        expect(screen.queryByText(/\(3\)/)).toBeNull();
        expect(screen.queryByText(/@\[/)).toBeNull();
    });

    it('traite le HTML comme du texte', () => {
        const { container } = renderComments([
            comment({ body: '<img src=x onerror=alert(1)> <b>gras</b>' }),
        ]);

        expect(container.querySelector('img')).toBeNull();
        expect(container.querySelector('b')).toBeNull();
        expect(screen.getByText(/<img src=x/)).toBeTruthy();
    });

    it('indique qu’un commentaire a été modifié', () => {
        renderComments([comment({ edited: true })]);

        expect(screen.getByText(/modifié/)).toBeTruthy();
    });

    it('ne propose Modifier et Supprimer que selon les droits', () => {
        renderComments([
            comment({
                id: 1,
                body: 'Le mien',
                can_edit: true,
                can_delete: true,
            }),
            comment({ id: 2, body: 'Celui d’un autre' }),
        ]);

        expect(
            screen.getAllByRole('button', { name: 'Modifier' }),
        ).toHaveLength(1);
        expect(
            screen.getAllByRole('button', { name: 'Supprimer' }),
        ).toHaveLength(1);
    });

    it('demande confirmation avant de supprimer, puis envoie la requête', async () => {
        const user = userEvent.setup();
        renderComments([comment({ id: 5, can_delete: true })]);

        await user.click(screen.getByRole('button', { name: 'Supprimer' }));

        expect(deleteRequest).not.toHaveBeenCalled();

        const dialog = await screen.findByRole('dialog');
        await user.click(
            within(dialog).getByRole('button', { name: 'Supprimer' }),
        );

        expect(deleteRequest).toHaveBeenCalledTimes(1);
        expect(deleteRequest.mock.calls[0][0]).toBe('/commentaires/supprimer');
    });

    it('annuler la confirmation ne supprime rien', async () => {
        const user = userEvent.setup();
        renderComments([comment({ can_delete: true })]);

        await user.click(screen.getByRole('button', { name: 'Supprimer' }));
        const dialog = await screen.findByRole('dialog');
        await user.click(
            within(dialog).getByRole('button', { name: 'Annuler' }),
        );

        expect(deleteRequest).not.toHaveBeenCalled();
    });

    it('ouvre l’édition avec le texte actuel', async () => {
        const user = userEvent.setup();
        renderComments([comment({ body: 'Avant', can_edit: true })]);

        await user.click(screen.getByRole('button', { name: 'Modifier' }));

        const fields = screen.getAllByLabelText(
            'Commentaire',
        ) as HTMLTextAreaElement[];

        expect(fields.some((field) => field.value === 'Avant')).toBe(true);
        expect(
            screen.getByRole('button', { name: 'Enregistrer' }),
        ).toBeTruthy();
    });

    it('cache le formulaire quand on ne peut pas commenter', () => {
        renderComments([], false);

        expect(screen.queryByRole('button', { name: 'Publier' })).toBeNull();
    });

    it('insère une mention à l’endroit du curseur', async () => {
        const user = userEvent.setup();
        renderComments([]);

        const field = screen.getByLabelText(
            'Commentaire',
        ) as HTMLTextAreaElement;
        await user.type(field, 'Salut ');
        await user.selectOptions(
            screen.getByLabelText('Mentionner une personne'),
            '3',
        );

        expect(field.value).toBe('Salut @[Alice Roy](3) ');
    });

    it('le formulaire envoie vers la bonne adresse', () => {
        const { container } = renderComments([]);

        expect(container.querySelector('form')?.getAttribute('action')).toBe(
            '/commentaires',
        );
    });
});
