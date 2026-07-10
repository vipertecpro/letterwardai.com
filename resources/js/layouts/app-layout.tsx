import { usePage } from '@inertiajs/react';
import AiAppLayout from '@/layouts/app/ai-app-layout';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { BreadcrumbItem } from '@/types';

export default function AppLayout({
    breadcrumbs = [],
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const isSuperAdmin =
        user?.is_super_admin === true || user?.role === 'super_admin';

    if (!isSuperAdmin) {
        return <AiAppLayout>{children}</AiAppLayout>;
    }

    return (
        <AppLayoutTemplate breadcrumbs={breadcrumbs}>
            {children}
        </AppLayoutTemplate>
    );
}
