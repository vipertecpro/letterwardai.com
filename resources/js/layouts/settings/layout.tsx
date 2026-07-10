import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    CreditCard,
    KeyRound,
    Trash2,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import {
    DashboardPage,
    DashboardPageHeader,
} from '@/components/letterward/dashboard-page-shell';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { edit as editBilling } from '@/routes/app/settings/billing';
import { edit as editCompany } from '@/routes/app/settings/company';
import {
    deleteAccount as editDeleteAccount,
    edit,
} from '@/routes/app/settings/profile';
import { edit as editSecurity } from '@/routes/app/settings/security';

type SettingsNavItem = {
    title: string;
    description: string;
    href: ReturnType<typeof editCompany>;
    icon: LucideIcon;
};

export default function SettingsLayout({ children }: PropsWithChildren) {
    usePage();
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const sidebarNavItems: SettingsNavItem[] = [
        {
            title: 'Company',
            description: 'Workspace identity',
            href: editCompany(),
            icon: Building2,
        },
        {
            title: 'Billing',
            description: 'Plan and invoices',
            href: editBilling(),
            icon: CreditCard,
        },
        {
            title: 'Profile',
            description: 'Personal details',
            href: edit(),
            icon: UserRound,
        },
        {
            title: 'Security',
            description: 'Password and access',
            href: editSecurity(),
            icon: KeyRound,
        },
        {
            title: 'Delete account',
            description: 'Permanent closure',
            href: editDeleteAccount(),
            icon: Trash2,
        },
    ];

    return (
        <DashboardPage>
            <DashboardPageHeader
                title="Settings"
                description="Keep the workspace, billing, profile, and access controls ready for campaign production."
            />

            <div className="grid gap-5">
                <nav
                    className="-mx-1 flex gap-2 overflow-x-auto border-b border-border px-1 pb-3 dark:border-white/10"
                    aria-label="Settings"
                >
                    {sidebarNavItems.map((item, index) => (
                        <Link
                            key={`${toUrl(item.href)}-${index}`}
                            href={item.href}
                            prefetch
                            aria-current={
                                isCurrentOrParentUrl(item.href)
                                    ? 'page'
                                    : undefined
                            }
                            className={cn(
                                'group inline-flex min-h-12 shrink-0 items-center gap-3 rounded-md border px-3 py-2 text-left transition-colors',
                                isCurrentOrParentUrl(item.href)
                                    ? 'border-foreground bg-foreground text-background'
                                    : 'border-input bg-background text-muted-foreground hover:bg-muted hover:text-foreground',
                            )}
                        >
                            <item.icon className="size-4" />
                            <span className="grid gap-0.5">
                                <span className="text-sm leading-none font-medium">
                                    {item.title}
                                </span>
                                <span
                                    className={cn(
                                        'text-[11px] leading-none',
                                        isCurrentOrParentUrl(item.href)
                                            ? 'text-background/70'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {item.description}
                                </span>
                            </span>
                        </Link>
                    ))}
                </nav>

                <div className="min-w-0 flex-1">
                    <section className="w-full">{children}</section>
                </div>
            </div>
        </DashboardPage>
    );
}
