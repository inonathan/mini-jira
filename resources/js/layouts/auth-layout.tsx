import AuthLayoutTemplate from '@/layouts/auth/auth-split-layout';

export default function AuthLayout({
    title = '',
    description = '',
    headline,
    tagline,
    children,
}: {
    title?: string;
    description?: string;
    headline?: string;
    tagline?: string;
    children: React.ReactNode;
}) {
    return (
        <AuthLayoutTemplate
            title={title}
            description={description}
            headline={headline}
            tagline={tagline}
        >
            {children}
        </AuthLayoutTemplate>
    );
}
