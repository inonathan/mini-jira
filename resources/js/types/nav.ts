export type NavProject = {
    id: number;
    key: string;
    name: string;
    team: string;
    team_name: string;
    open_count: number;
};

export type NavData = {
    projects: NavProject[];
    current: {
        team: { slug: string | null; name: string | null };
        project: { key: string; name: string } | null;
        role: { value: string; label: string } | null;
        can_create: boolean;
        members: { id: number; name: string }[];
    } | null;
    sprint: {
        name: string;
        days_left: number;
        done: number;
        total: number;
    } | null;
};
