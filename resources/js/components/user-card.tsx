import { usePage } from '@inertiajs/react';
import { ChevronsUpDown } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { avatarColor } from '@/lib/avatar';

/** Carte de la personne connectée, en bas du menu latéral. */
export function UserCard() {
    const { auth, nav } = usePage().props;
    const getInitials = useInitials();

    if (!auth.user) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    data-test="sidebar-menu-button"
                    className="flex w-full items-center gap-3 rounded-2xl bg-sidebar-accent/60 px-3 py-2.5 text-left text-white hover:bg-sidebar-accent focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
                >
                    <span
                        aria-hidden="true"
                        className="flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold text-white"
                        style={{ backgroundColor: avatarColor(auth.user.id) }}
                    >
                        {getInitials(auth.user.name)}
                    </span>
                    <span className="grid min-w-0 flex-1 grid-cols-1 leading-tight">
                        <span className="truncate text-[13px] font-medium">
                            {auth.user.name}
                        </span>
                        {nav?.current?.role && (
                            <span className="truncate text-xs text-sidebar-foreground">
                                {nav.current.role.label}
                            </span>
                        )}
                    </span>
                    <ChevronsUpDown aria-hidden="true" className="size-4" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                align="end"
                side="top"
            >
                <UserMenuContent user={auth.user} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
