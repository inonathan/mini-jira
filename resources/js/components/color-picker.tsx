import { cn } from '@/lib/utils';

/** Couleurs proposées pour les étiquettes (toutes lisibles avec un texte blanc ou foncé). */
export const LABEL_COLORS = [
    '#1f4fc4',
    '#0e7490',
    '#146c3a',
    '#a85b00',
    '#b42318',
    '#7c3aed',
    '#6b7688',
    '#17223a',
];

/** Choix d'une couleur parmi des pastilles ; envoie la valeur sous `name`. */
export default function ColorPicker({
    name = 'color',
    legend,
    defaultValue = LABEL_COLORS[0],
    idPrefix,
}: {
    name?: string;
    legend: string;
    defaultValue?: string;
    idPrefix: string;
}) {
    const colors = LABEL_COLORS.includes(defaultValue)
        ? LABEL_COLORS
        : [defaultValue, ...LABEL_COLORS];

    return (
        <fieldset className="grid grid-cols-1 gap-2">
            <legend className="text-sm leading-none font-medium">
                {legend}
            </legend>
            <div className="mt-2 flex flex-wrap gap-2">
                {colors.map((color) => (
                    <label
                        key={color}
                        htmlFor={`${idPrefix}-${color.slice(1)}`}
                        className="cursor-pointer"
                    >
                        <input
                            id={`${idPrefix}-${color.slice(1)}`}
                            type="radio"
                            name={name}
                            value={color}
                            defaultChecked={color === defaultValue}
                            className="peer sr-only"
                        />
                        <span
                            className={cn(
                                'block size-8 rounded-lg border-2 border-transparent ring-offset-2 ring-offset-card transition',
                                'peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:ring-2 peer-focus-visible:ring-ring',
                            )}
                            style={{ backgroundColor: color }}
                        />
                        <span className="sr-only">{color}</span>
                    </label>
                ))}
            </div>
        </fieldset>
    );
}
