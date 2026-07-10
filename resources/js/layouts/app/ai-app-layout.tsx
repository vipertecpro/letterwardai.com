import { Link, usePage } from '@inertiajs/react';
import {
    CircleGauge,
    FolderKanban,
    LayoutDashboard,
    Settings,
} from 'lucide-react';

import { NavUser } from '@/components/nav-user';
import { ThemeToggle } from '@/components/theme-toggle';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Progress } from '@/components/ui/progress';
import { Separator } from '@/components/ui/separator';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarHeader,
    SidebarInset,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarProvider,
    SidebarRail,
    SidebarTrigger,
} from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import { dashboard } from '@/routes/app';
import { index as projectsIndex } from '@/routes/app/projects';
import { edit as companyEdit } from '@/routes/app/settings/company';
import type { User } from '@/types';

type UsageSummary = {
    ai_credits_remaining?: number | null;
    ai_credits_used?: number;
    max_projects?: number | null;
    monthly_ai_credits?: number | null;
    next_billing_date?: string | null;
    next_billing_label?: string;
    plan_name?: string;
    projects_used?: number;
    storage_limit_mb?: number | null;
    storage_used_mb?: number;
};

type SharedProps = {
    auth: {
        user?: User | null;
    };
    sidebarOpen?: boolean;
    workspace?: {
        name?: string | null;
        plan_label?: string | null;
        usage_summary?: UsageSummary | null;
    } | null;
};

const navigation = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutDashboard,
    },
    {
        title: 'Projects',
        href: projectsIndex(),
        icon: FolderKanban,
    },
];

export default function AiAppLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const { props, url } = usePage<SharedProps>();
    const { auth, sidebarOpen = true, workspace } = props;
    const pageTitle = titleForUrl(url);

    return (
        <SidebarProvider defaultOpen={sidebarOpen}>
            <LetterwardSidebar url={url} user={auth.user} />
            <SidebarInset className="min-w-0 bg-background">
                <header className="sticky top-0 z-20 flex h-14 items-center border-b bg-background/90 px-3 backdrop-blur sm:px-5">
                    <div className="flex min-w-0 flex-1 items-center gap-3">
                        <SidebarTrigger />
                        <Separator orientation="vertical" className="h-5" />
                        <div className="min-w-0">
                            <p className="truncate text-sm font-semibold">
                                {pageTitle}
                            </p>
                            <p className="hidden truncate text-xs text-muted-foreground sm:block">
                                {workspace?.name ?? 'Creative workspace'}
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-1.5">
                        <UsagePopover
                            usage={workspace?.usage_summary ?? null}
                            planLabel={
                                workspace?.usage_summary?.plan_name ??
                                workspace?.plan_label ??
                                'Free Trial'
                            }
                        />
                        <ThemeToggle />
                        {auth.user ? <HeaderAccount user={auth.user} /> : null}
                    </div>
                </header>

                <main className="min-h-[calc(100svh-3.5rem)] min-w-0 overflow-x-hidden bg-[radial-gradient(circle_at_top_right,color-mix(in_oklch,var(--primary),transparent_92%),transparent_28rem)] px-3 py-5 sm:px-5 lg:px-7 lg:py-7">
                    <div className="mx-auto w-full max-w-[96rem]">
                        {children}
                    </div>
                </main>
            </SidebarInset>
        </SidebarProvider>
    );
}

function LetterwardSidebar({ url, user }: { url: string; user?: User | null }) {
    return (
        <Sidebar collapsible="icon">
            <SidebarHeader className="p-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary text-xs font-semibold text-primary-foreground">
                                    LW
                                </span>
                                <span className="min-w-0">
                                    <span className="block truncate font-semibold">
                                        Letterward AI
                                    </span>
                                    <span className="block truncate text-xs text-sidebar-foreground/60">
                                        AI Content Studio
                                    </span>
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <SidebarGroup>
                    <SidebarGroupContent>
                        <SidebarMenu>
                            {navigation.map((item) => {
                                const Icon = item.icon;
                                const active = isActive(url, item.href.url);

                                return (
                                    <SidebarMenuItem key={item.title}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={active}
                                            tooltip={item.title}
                                        >
                                            <Link href={item.href} prefetch>
                                                <Icon />
                                                <span>{item.title}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter className="gap-2 p-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            asChild
                            isActive={url.startsWith('/app/settings')}
                            tooltip="Settings"
                        >
                            <Link href={companyEdit()} prefetch>
                                <Settings />
                                <span>Settings</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <Separator />
                {user ? <NavUser /> : null}
            </SidebarFooter>
            <SidebarRail />
        </Sidebar>
    );
}

function UsagePopover({
    planLabel,
    usage,
}: {
    planLabel: string;
    usage: UsageSummary | null;
}) {
    if (!usage) {
        return null;
    }

    const creditsUsed = usage.ai_credits_used ?? 0;
    const creditLimit = usage.monthly_ai_credits ?? null;
    const storageUsed = usage.storage_used_mb ?? 0;
    const storageLimit = usage.storage_limit_mb ?? null;

    return (
        <Popover>
            <PopoverTrigger asChild>
                <Button type="button" variant="outline" size="sm">
                    <CircleGauge data-icon="inline-start" />
                    <span className="hidden sm:inline">Usage</span>
                </Button>
            </PopoverTrigger>
            <PopoverContent align="end" className="w-80">
                <div className="flex flex-col gap-4">
                    <div>
                        <p className="text-sm font-semibold">{planLabel}</p>
                        <p className="text-xs text-muted-foreground">
                            {usage.next_billing_label ?? 'Renews'}{' '}
                            {formatDate(usage.next_billing_date)}
                        </p>
                    </div>
                    <Separator />
                    <UsageProgress
                        label="Creative Credits"
                        used={creditsUsed}
                        limit={creditLimit}
                        valueLabel={`${formatNumber(usage.ai_credits_remaining)} remaining`}
                    />
                    <UsageProgress
                        label="Storage"
                        used={storageUsed}
                        limit={storageLimit}
                        valueLabel={`${formatNumber(storageUsed)} MB used`}
                    />
                    <div className="flex items-center justify-between gap-3 text-xs">
                        <span className="text-muted-foreground">Projects</span>
                        <span className="font-medium">
                            {formatNumber(usage.projects_used)} /{' '}
                            {formatNumber(usage.max_projects)}
                        </span>
                    </div>
                </div>
            </PopoverContent>
        </Popover>
    );
}

function UsageProgress({
    label,
    limit,
    used,
    valueLabel,
}: {
    label: string;
    limit?: number | null;
    used: number;
    valueLabel: string;
}) {
    const value = limit && limit > 0 ? Math.min(100, (used / limit) * 100) : 0;

    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-center justify-between gap-3 text-xs">
                <span className="font-medium">{label}</span>
                <span className="text-muted-foreground">{valueLabel}</span>
            </div>
            <Progress value={value} />
        </div>
    );
}

function HeaderAccount({ user }: { user: User }) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Open account menu"
                >
                    <Avatar className="size-7">
                        <AvatarImage src={user.avatar ?? undefined} alt="" />
                        <AvatarFallback>{initials(user.name)}</AvatarFallback>
                    </Avatar>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-64">
                <UserMenuContent user={user} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function titleForUrl(url: string): string {
    if (url.startsWith('/app/projects/create')) {
        return 'Create Project';
    }

    if (/^\/app\/projects\/\d+/.test(url)) {
        return 'Project Workspace';
    }

    if (url.startsWith('/app/projects')) {
        return 'Projects';
    }

    if (url.startsWith('/app/settings')) {
        return 'Settings';
    }

    return 'Dashboard';
}

function isActive(url: string, href: string): boolean {
    if (href === '/app/dashboard') {
        return url.startsWith(href);
    }

    return url.startsWith(href.split('?')[0]);
}

function initials(name?: string | null): string {
    return (name ?? 'LW')
        .split(' ')
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();
}

function formatNumber(value?: number | null): string {
    return value === null || value === undefined
        ? 'Unlimited'
        : new Intl.NumberFormat().format(value);
}

function formatDate(value?: string | null): string {
    if (!value) {
        return 'not scheduled';
    }

    return new Intl.DateTimeFormat(undefined, {
        day: 'numeric',
        month: 'short',
    }).format(new Date(`${value}T00:00:00`));
}
