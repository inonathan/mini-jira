import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { start } from '@/routes/demo';

type Props = {
    variant?: 'default' | 'secondary' | 'outline';
    fullWidth?: boolean;
};

/** Crée un espace de démonstration temporaire pour la personne et l'y connecte, sans compte à créer. */
export default function DemoButton({ variant = 'default', fullWidth }: Props) {
    return (
        <Form {...start.form()} className="flex flex-col items-center gap-2">
            {({ processing, errors }) => (
                <>
                    <Button
                        type="submit"
                        variant={variant}
                        className={fullWidth ? 'w-full' : undefined}
                        disabled={processing}
                        data-test="demo-button"
                    >
                        {processing && <Spinner />}
                        Essayer la démo
                    </Button>
                    <InputError message={errors.demo} />
                </>
            )}
        </Form>
    );
}
