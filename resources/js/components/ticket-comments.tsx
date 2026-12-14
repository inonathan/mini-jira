import { Form, router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import ConfirmButton from '@/components/confirm-button';
import InputError from '@/components/input-error';
import { NativeSelect, NativeTextarea } from '@/components/native-fields';
import { Button } from '@/components/ui/button';
import {
    destroy as destroyComment,
    store as storeComment,
    update as updateComment,
} from '@/routes/teams/projects/tickets/comments';
import MemberAvatar from '@/components/member-avatar';
import type { MemberOption } from '@/types/tickets';

export type CommentData = {
    id: number;
    author: string;
    author_id?: number | null;
    body: string;
    at: string | null;
    edited: boolean;
    can_edit: boolean;
    can_delete: boolean;
};

type Args = { team: string; project: string; ticket: number };

const MENTION = /@\[([^\]\n]{1,100})\]\((\d+)\)/g;

/** Texte d'un commentaire : les mentions « @[Nom](id) » sont mises en évidence, le reste est du texte brut. */
function CommentBody({ body }: { body: string }) {
    const parts: (string | { name: string; key: string })[] = [];
    let last = 0;

    for (const match of body.matchAll(MENTION)) {
        const start = match.index ?? 0;

        if (start > last) {
            parts.push(body.slice(last, start));
        }

        parts.push({ name: match[1], key: `${start}-${match[2]}` });
        last = start + match[0].length;
    }

    if (last < body.length) {
        parts.push(body.slice(last));
    }

    return (
        <p className="break-words whitespace-pre-wrap">
            {parts.map((part, index) =>
                typeof part === 'string' ? (
                    <span key={index}>{part}</span>
                ) : (
                    <span
                        key={part.key}
                        className="rounded bg-secondary px-1 font-medium text-secondary-foreground"
                    >
                        @{part.name}
                    </span>
                ),
            )}
        </p>
    );
}

function CommentForm({
    action,
    members,
    initial,
    submitLabel,
    onDone,
}: {
    action: { action: string; method: 'get' | 'post' };
    members: MemberOption[];
    initial?: string;
    submitLabel: string;
    onDone?: () => void;
}) {
    const field = useRef<HTMLTextAreaElement>(null);

    const mention = (id: string) => {
        const member = members.find((item) => String(item.id) === id);
        const element = field.current;

        if (!member || !element) {
            return;
        }

        element.setRangeText(
            `@[${member.name}](${member.id}) `,
            element.selectionStart,
            element.selectionEnd,
            'end',
        );
        element.focus();
    };

    return (
        <Form
            {...action}
            resetOnSuccess={initial === undefined}
            options={{ preserveScroll: true }}
            onSuccess={onDone}
            className="space-y-2"
        >
            {({ processing, errors }) => (
                <>
                    <NativeTextarea
                        ref={field}
                        name="body"
                        defaultValue={initial}
                        required
                        maxLength={5000}
                        aria-label="Commentaire"
                        className="min-h-24"
                    />
                    <InputError message={errors.body} />
                    <div className="flex flex-wrap items-center gap-2">
                        <Button type="submit" size="sm" disabled={processing}>
                            {submitLabel}
                        </Button>
                        <NativeSelect
                            aria-label="Mentionner une personne"
                            className="h-8 text-xs"
                            value=""
                            onChange={(event) => mention(event.target.value)}
                        >
                            <option value="">Mentionner…</option>
                            {members.map((member) => (
                                <option key={member.id} value={member.id}>
                                    {member.name}
                                </option>
                            ))}
                        </NativeSelect>
                        {onDone && (
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                onClick={onDone}
                            >
                                Annuler
                            </Button>
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}

export default function TicketComments({
    args,
    comments,
    members,
    canComment,
}: {
    args: Args;
    comments: CommentData[];
    members: MemberOption[];
    canComment: boolean;
}) {
    const [editing, setEditing] = useState<number | null>(null);

    return (
        <section
            aria-labelledby="comments-title"
            className="rounded-2xl border bg-card"
        >
            <h2
                id="comments-title"
                className="border-b p-5 font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase"
            >
                Commentaires ({comments.length})
            </h2>

            <ul className="divide-y">
                {comments.map((comment) => (
                    <li key={comment.id} className="flex gap-3 p-4 px-5">
                        {comment.author_id != null && (
                            <MemberAvatar
                                userId={comment.author_id}
                                name={comment.author}
                                className="size-8 text-[11px]"
                            />
                        )}
                        <div className="min-w-0 flex-1 space-y-2">
                            <p className="text-sm text-muted-foreground">
                                <span className="font-medium text-foreground">
                                    {comment.author}
                                </span>{' '}
                                <span className="font-mono text-[11px] tracking-[0.06em] uppercase">
                                    {comment.at}
                                    {comment.edited && ' · modifié'}
                                </span>
                            </p>

                            {editing === comment.id ? (
                                <CommentForm
                                    action={updateComment.form({
                                        ...args,
                                        comment: comment.id,
                                    })}
                                    members={members}
                                    initial={comment.body}
                                    submitLabel="Enregistrer"
                                    onDone={() => setEditing(null)}
                                />
                            ) : (
                                <CommentBody body={comment.body} />
                            )}

                            {editing !== comment.id &&
                                (comment.can_edit || comment.can_delete) && (
                                    <div className="flex gap-2">
                                        {comment.can_edit && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() =>
                                                    setEditing(comment.id)
                                                }
                                            >
                                                Modifier
                                            </Button>
                                        )}
                                        {comment.can_delete && (
                                            <ConfirmButton
                                                trigger={
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                    >
                                                        Supprimer
                                                    </Button>
                                                }
                                                title="Supprimer ce commentaire ?"
                                                description="Cette action est définitive."
                                                confirmLabel="Supprimer"
                                                onConfirm={() =>
                                                    destroyCommentRequest(
                                                        args,
                                                        comment.id,
                                                    )
                                                }
                                            />
                                        )}
                                    </div>
                                )}
                        </div>
                    </li>
                ))}
                {comments.length === 0 && (
                    <li className="p-5 text-muted-foreground">
                        Aucun commentaire pour l’instant.
                    </li>
                )}
            </ul>

            {canComment && (
                <div className="border-t p-5">
                    <CommentForm
                        action={storeComment.form(args)}
                        members={members}
                        submitLabel="Publier"
                    />
                </div>
            )}
        </section>
    );
}

function destroyCommentRequest(args: Args, comment: number) {
    router.delete(destroyComment.url({ ...args, comment }), {
        preserveScroll: true,
    });
}
