import { Form, router } from '@inertiajs/react';
import ConfirmButton from '@/components/confirm-button';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    destroy as destroyAttachment,
    show as downloadAttachment,
    store as storeAttachment,
} from '@/routes/teams/projects/tickets/attachments';

export type AttachmentData = {
    id: number;
    name: string;
    size: number;
    uploader: string;
    at: string | null;
    can_delete: boolean;
};

type Args = { team: string; project: string; ticket: number };

const ACCEPT = '.png,.jpg,.jpeg,.gif,.webp,.pdf,.txt,.md,.csv,.zip';

function formatSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} o`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} Ko`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1).replace('.', ',')} Mo`;
}

export default function TicketAttachments({
    args,
    attachments,
    canAttach,
}: {
    args: Args;
    attachments: AttachmentData[];
    canAttach: boolean;
}) {
    return (
        <section
            aria-labelledby="attachments-title"
            className="rounded-2xl border bg-card"
        >
            <h2
                id="attachments-title"
                className="border-b p-5 font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase"
            >
                Pièces jointes ({attachments.length})
            </h2>

            <ul className="divide-y">
                {attachments.map((attachment) => (
                    <li
                        key={attachment.id}
                        className="flex flex-wrap items-center gap-3 p-4 px-5"
                    >
                        <div className="min-w-0 flex-1">
                            {/* Téléchargement direct : ce n'est pas une page de l'application. */}
                            <a
                                href={downloadAttachment.url({
                                    ...args,
                                    attachment: attachment.id,
                                })}
                                className="block truncate font-medium hover:underline"
                            >
                                {attachment.name}
                            </a>
                            <p className="text-sm text-muted-foreground">
                                {formatSize(attachment.size)} ·{' '}
                                {attachment.uploader} · {attachment.at}
                            </p>
                        </div>
                        {attachment.can_delete && (
                            <ConfirmButton
                                trigger={
                                    <Button size="sm" variant="outline">
                                        Retirer
                                    </Button>
                                }
                                title={`Retirer « ${attachment.name} » ?`}
                                description="Le fichier est supprimé définitivement."
                                confirmLabel="Retirer"
                                onConfirm={() =>
                                    router.delete(
                                        destroyAttachment.url({
                                            ...args,
                                            attachment: attachment.id,
                                        }),
                                        { preserveScroll: true },
                                    )
                                }
                            />
                        )}
                    </li>
                ))}
                {attachments.length === 0 && (
                    <li className="p-5 text-muted-foreground">
                        Aucun fichier joint.
                    </li>
                )}
            </ul>

            {canAttach && (
                <Form
                    {...storeAttachment.form(args)}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    className="space-y-2 border-t p-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="flex flex-wrap items-center gap-2">
                                <input
                                    type="file"
                                    name="file"
                                    accept={ACCEPT}
                                    required
                                    aria-label="Fichier à joindre"
                                    className="block max-w-full min-w-0 cursor-pointer rounded-md border border-input bg-background text-sm text-muted-foreground file:mr-3 file:cursor-pointer file:border-0 file:border-r file:border-input file:bg-primary file:px-3 file:py-2 file:text-sm file:font-medium file:text-primary-foreground hover:file:bg-primary/90"
                                />
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={processing}
                                >
                                    Joindre
                                </Button>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                10 Mo au plus. Images, PDF, texte, CSV et ZIP.
                            </p>
                            <InputError message={errors.file} />
                        </>
                    )}
                </Form>
            )}
        </section>
    );
}
