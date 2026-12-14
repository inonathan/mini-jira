export type Option = { value: string; label: string };

export type LabelData = { id: number; name: string; color: string };

export type MemberOption = { id: number; name: string };

export type TeamRef = { name: string; slug: string };

export type ProjectRef = { key: string; name: string; archived?: boolean };

export type TicketRow = {
    number: number;
    key: string;
    title: string;
    status: string;
    status_label: string;
    priority: string;
    priority_label: string;
    points: number | null;
    comments_count: number;
    attachments_count: number;
    sprint: string | null;
    assignee: { id: number; name: string } | null;
    labels: LabelData[];
};
