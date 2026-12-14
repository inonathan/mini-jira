import { useInitials } from '@/hooks/use-initials';
import { avatarColor } from '@/lib/avatar';
import { cn } from '@/lib/utils';

/** Pastille d'initiales : chaque personne garde sa couleur partout. */
export default function MemberAvatar({
    userId,
    name,
    className,
}: {
    userId: number;
    name: string;
    className?: string;
}) {
    const getInitials = useInitials();

    return (
        <span
            aria-hidden="true"
            title={name}
            className={cn(
                'flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white',
                className,
            )}
            style={{ backgroundColor: avatarColor(userId) }}
        >
            {getInitials(name)}
        </span>
    );
}
