import { Form } from '@inertiajs/react';
import { useRef, useState } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

export default function DeleteUser({
    assignedCount = 0,
}: {
    assignedCount?: number;
}) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const [understood, setUnderstood] = useState(false);

    return (
        <section
            aria-labelledby="delete-account"
            className="rounded-2xl border border-destructive/50 bg-card p-5"
        >
            <h2
                id="delete-account"
                className="font-serif text-2xl leading-tight"
            >
                Supprimer mon compte
            </h2>
            <p className="mt-2 text-sm text-muted-foreground">
                Vos données personnelles sont effacées. Vos tickets et
                commentaires restent, signés « Utilisateur supprimé ». Cette
                action est définitive.
            </p>

            <Dialog onOpenChange={() => setUnderstood(false)}>
                <DialogTrigger asChild>
                    <Button
                        variant="destructive"
                        className="mt-4"
                        data-test="delete-user-button"
                    >
                        Supprimer mon compte…
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogTitle className="font-serif text-2xl font-normal">
                        Supprimer votre compte ?
                    </DialogTitle>
                    <DialogDescription>
                        Cette action est définitive.{' '}
                        {assignedCount > 0
                            ? `Vos ${assignedCount} ticket${assignedCount > 1 ? 's assignés redeviennent non assignés' : ' assigné redevient non assigné'}.`
                            : 'Vos sessions sont fermées sur tous les appareils.'}
                    </DialogDescription>

                    <p className="rounded-xl bg-destructive/10 px-4 py-3 text-sm text-destructive">
                        Si vous êtes le dernier administrateur d’une équipe,
                        nommez d’abord un remplaçant.
                    </p>

                    <Form
                        {...ProfileController.destroy.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        onError={() => passwordInput.current?.focus()}
                        resetOnSuccess
                        className="grid grid-cols-1 gap-5"
                    >
                        {({ resetAndClearErrors, processing, errors }) => (
                            <>
                                <div className="grid grid-cols-1 gap-2">
                                    <Label htmlFor="delete-password">
                                        Mot de passe
                                    </Label>

                                    <PasswordInput
                                        id="delete-password"
                                        name="password"
                                        ref={passwordInput}
                                        autoComplete="current-password"
                                    />

                                    <InputError message={errors.password} />
                                    <InputError message={errors.account} />
                                </div>

                                <label className="flex cursor-pointer items-center gap-3 text-sm font-medium">
                                    <input
                                        type="checkbox"
                                        checked={understood}
                                        onChange={(event) =>
                                            setUnderstood(event.target.checked)
                                        }
                                        className="size-4 accent-primary"
                                    />
                                    Je comprends que mon compte sera supprimé
                                    définitivement
                                </label>

                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            onClick={() =>
                                                resetAndClearErrors()
                                            }
                                        >
                                            Annuler
                                        </Button>
                                    </DialogClose>

                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        disabled={processing || !understood}
                                        data-test="confirm-delete-user-button"
                                    >
                                        Supprimer définitivement
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </section>
    );
}
