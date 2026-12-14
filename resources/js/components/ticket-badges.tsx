import { cn } from '@/lib/utils';
import type { LabelData } from '@/types/tickets';

const base =
    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap';

const STATUS_CLASSES: Record<string, string> = {
    todo: 'bg-[#e8ebf0] text-[#3a4556] dark:bg-[#232f47] dark:text-[#c9d2e3]',
    in_progress:
        'bg-[#dce6fb] text-[#15388f] dark:bg-[#1c2b52] dark:text-[#c3d4ff]',
    in_review:
        'bg-[#fde3cf] text-[#7a3300] dark:bg-[#4a2a10] dark:text-[#ffd2ad]',
    done: 'bg-[#e3f3e9] text-[#146c3a] dark:bg-[#12301f] dark:text-[#a7e3bf]',
};

/** Couleur du point de chaque statut (colonnes, pastilles). */
export const STATUS_DOT: Record<string, string> = {
    todo: 'bg-[#6b7688] dark:bg-[#9aa5b8]',
    in_progress: 'bg-[#1f4fc4] dark:bg-[#8fb0ff]',
    in_review: 'bg-[#a85b00] dark:bg-[#ffc59a]',
    done: 'bg-[#146c3a] dark:bg-[#85d6a5]',
};

const PRIORITY_CLASSES: Record<string, string> = {
    urgent: 'bg-[#9f1d1d] text-white dark:bg-[#a8302a]',
    high: 'bg-[#fde3cf] text-[#7a3300] dark:bg-[#4a2a10] dark:text-[#ffd2ad]',
    medium: 'bg-[#dce6fb] text-[#15388f] dark:bg-[#1c2b52] dark:text-[#c3d4ff]',
    low: 'bg-[#e8ebf0] text-[#3a4556] dark:bg-[#232f47] dark:text-[#c9d2e3]',
};

function Dot({ className }: { className?: string }) {
    return (
        <span
            aria-hidden="true"
            className={cn('size-1.5 rounded-full bg-current', className)}
        />
    );
}

/** Le libellé accompagne toujours la couleur. */
export function StatusBadge({
    value,
    label,
}: {
    value: string;
    label: string;
}) {
    return (
        <span
            className={cn(base, STATUS_CLASSES[value] ?? STATUS_CLASSES.todo)}
        >
            <Dot className={STATUS_DOT[value] ?? STATUS_DOT.todo} />
            {label}
        </span>
    );
}

export function PriorityBadge({
    value,
    label,
}: {
    value: string;
    label: string;
}) {
    return (
        <span
            className={cn(
                base,
                PRIORITY_CLASSES[value] ?? PRIORITY_CLASSES.low,
            )}
        >
            <Dot />
            {label}
        </span>
    );
}

export function LabelChip({ label }: { label: LabelData }) {
    return (
        <span className="inline-flex items-center gap-1.5 rounded-md bg-secondary px-2 py-0.5 text-[11px] font-medium text-secondary-foreground">
            <span
                aria-hidden="true"
                className="size-1.5 rounded-full"
                style={{ backgroundColor: label.color }}
            />
            {label.name}
        </span>
    );
}
