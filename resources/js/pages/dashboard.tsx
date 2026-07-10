import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CircleGauge,
    FolderKanban,
    HardDrive,
    Plus,
    Sparkles,
} from 'lucide-react';

import { ProjectCard } from '@/components/studio/project-card';
import { StudioStatusBadge } from '@/components/studio/status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardAction,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Progress } from '@/components/ui/progress';
import { Separator } from '@/components/ui/separator';
import { create, index, show } from '@/routes/app/projects';
import type { StudioProject, User } from '@/types';

type UsageSummary = {
    ai_credits_remaining?: number | null;
    ai_credits_used?: number;
    monthly_ai_credits?: number | null;
    next_billing_date?: string | null;
    next_billing_label?: string;
    plan_name?: string;
    storage_limit_mb?: number | null;
    storage_used_mb?: number;
};

type SharedProps = {
    auth: {
        user?: User | null;
    };
    workspace?: {
        plan_label?: string | null;
        usage_summary?: UsageSummary | null;
    } | null;
};

type Props = {
    continueProjects: StudioProject[];
    metrics: {
        active_projects: number;
        generated_assets: number;
    };
    recentProjects: StudioProject[];
};

export default function Dashboard({
    continueProjects,
    metrics,
    recentProjects,
}: Props) {
    const { auth, workspace } = usePage<SharedProps>().props;
    const usage = workspace?.usage_summary ?? null;
    const firstName = auth.user?.name?.split(' ')[0] ?? 'there';
    const isEmpty = recentProjects.length === 0;

    return (
        <>
            <Head title="Dashboard" />

            <section className="flex flex-col gap-7">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div className="min-w-0">
                        <p className="text-xs font-medium text-primary">
                            Creative overview
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                            Welcome back, {firstName}
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm text-muted-foreground">
                            Pick up an active project or turn a new brief into
                            post, image, and video assets.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {!isEmpty ? (
                            <Button asChild variant="outline">
                                <Link href={index()} prefetch>
                                    View Projects
                                </Link>
                            </Button>
                        ) : null}
                        <Button asChild>
                            <Link href={create()} prefetch>
                                <Plus data-icon="inline-start" />
                                Create Project
                            </Link>
                        </Button>
                    </div>
                </header>

                {isEmpty ? (
                    <EmptyDashboard />
                ) : (
                    <>
                        <section className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            <MetricCard
                                icon={FolderKanban}
                                label="Active Projects"
                                value={formatNumber(metrics.active_projects)}
                            />
                            <MetricCard
                                icon={CircleGauge}
                                label="Creative Credits Remaining"
                                value={formatNumber(
                                    usage?.ai_credits_remaining,
                                )}
                            />
                            <MetricCard
                                icon={HardDrive}
                                label="Storage Used"
                                value={`${formatNumber(usage?.storage_used_mb ?? 0)} MB`}
                            />
                            <MetricCard
                                icon={Sparkles}
                                label="Generated Assets"
                                value={formatNumber(metrics.generated_assets)}
                            />
                        </section>

                        <section className="grid gap-5 xl:grid-cols-[minmax(0,1.6fr)_minmax(18rem,0.8fr)]">
                            <Card>
                                <CardHeader>
                                    <div>
                                        <CardTitle>Continue Creating</CardTitle>
                                        <CardDescription>
                                            Projects with work still in
                                            progress.
                                        </CardDescription>
                                    </div>
                                    <CardAction>
                                        <Button
                                            asChild
                                            variant="ghost"
                                            size="sm"
                                        >
                                            <Link href={index()} prefetch>
                                                View all
                                                <ArrowRight data-icon="inline-end" />
                                            </Link>
                                        </Button>
                                    </CardAction>
                                </CardHeader>
                                <CardContent className="flex flex-col gap-2">
                                    {continueProjects.length > 0 ? (
                                        continueProjects.map((project) => (
                                            <ContinueProjectRow
                                                key={project.id}
                                                project={project}
                                            />
                                        ))
                                    ) : (
                                        <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                                            Every recent project is complete.
                                        </p>
                                    )}
                                </CardContent>
                            </Card>

                            <UsageOverview usage={usage} />
                        </section>

                        <section className="flex flex-col gap-4">
                            <div className="flex items-center justify-between gap-3">
                                <div>
                                    <h2 className="text-lg font-semibold">
                                        Recent Projects
                                    </h2>
                                    <p className="text-sm text-muted-foreground">
                                        Your latest creative workspaces.
                                    </p>
                                </div>
                            </div>
                            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                                {recentProjects.map((project) => (
                                    <ProjectCard
                                        key={project.id}
                                        project={project}
                                    />
                                ))}
                            </div>
                        </section>
                    </>
                )}
            </section>
        </>
    );
}

function EmptyDashboard() {
    return (
        <Card className="overflow-hidden border-primary/15 bg-[radial-gradient(circle_at_top_right,color-mix(in_oklch,var(--primary),transparent_78%),transparent_24rem)]">
            <CardContent className="p-0">
                <Empty className="min-h-[30rem] border-0">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <Sparkles />
                        </EmptyMedia>
                        <EmptyTitle>Create your first project</EmptyTitle>
                        <EmptyDescription>
                            Start with one focused campaign brief. Letterward
                            will keep the post, images, and video together in a
                            dedicated workspace.
                        </EmptyDescription>
                    </EmptyHeader>
                    <EmptyContent>
                        <Button asChild size="lg">
                            <Link href={create()}>
                                <Plus data-icon="inline-start" />
                                Create Your First Project
                            </Link>
                        </Button>
                    </EmptyContent>
                </Empty>
            </CardContent>
        </Card>
    );
}

function MetricCard({
    icon: Icon,
    label,
    value,
}: {
    icon: typeof FolderKanban;
    label: string;
    value: string;
}) {
    return (
        <Card className="py-4">
            <CardContent className="flex items-center gap-3 px-4">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                    <Icon />
                </span>
                <div className="min-w-0">
                    <p className="truncate text-xs text-muted-foreground">
                        {label}
                    </p>
                    <p className="mt-0.5 text-xl font-semibold">{value}</p>
                </div>
            </CardContent>
        </Card>
    );
}

function ContinueProjectRow({ project }: { project: StudioProject }) {
    const channels = project.channels?.map((channel) => channel.name) ?? [];

    return (
        <div className="flex flex-col gap-3 rounded-lg border bg-muted/25 p-3 sm:flex-row sm:items-center">
            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-2">
                    <p className="truncate font-medium">{project.name}</p>
                    <StudioStatusBadge
                        status={project.current_step}
                        label={stageLabel(project.current_step)}
                    />
                </div>
                <p className="mt-1 truncate text-xs text-muted-foreground">
                    {channels.length > 0
                        ? channels.join(' · ')
                        : 'No channels selected'}{' '}
                    · Updated {formatRelative(project.updated_at)}
                </p>
            </div>
            <Button asChild variant="outline" size="sm">
                <Link
                    href={show(
                        { project: project.id },
                        {
                            query: {
                                tab: tabForStage(project.current_step),
                            },
                        },
                    )}
                    prefetch
                >
                    Continue
                    <ArrowRight data-icon="inline-end" />
                </Link>
            </Button>
        </div>
    );
}

function UsageOverview({ usage }: { usage: UsageSummary | null }) {
    const creditLimit = usage?.monthly_ai_credits ?? null;
    const creditsUsed = usage?.ai_credits_used ?? 0;
    const storageLimit = usage?.storage_limit_mb ?? null;
    const storageUsed = usage?.storage_used_mb ?? 0;

    return (
        <Card>
            <CardHeader>
                <CardTitle>Usage Overview</CardTitle>
                <CardDescription>
                    {usage?.plan_name ?? 'Free Trial'} ·{' '}
                    {usage?.next_billing_label ?? 'Renews'}{' '}
                    {formatDate(usage?.next_billing_date)}
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-5">
                <UsageRow
                    label="Creative Credits"
                    value={percent(creditsUsed, creditLimit)}
                    detail={`${formatNumber(creditsUsed)} of ${formatNumber(creditLimit)} used`}
                />
                <Separator />
                <UsageRow
                    label="Storage"
                    value={percent(storageUsed, storageLimit)}
                    detail={`${formatNumber(storageUsed)} MB of ${formatNumber(storageLimit)} MB used`}
                />
            </CardContent>
        </Card>
    );
}

function UsageRow({
    detail,
    label,
    value,
}: {
    detail: string;
    label: string;
    value: number;
}) {
    return (
        <div className="flex flex-col gap-2">
            <div className="flex items-center justify-between gap-3 text-xs">
                <span className="font-medium">{label}</span>
                <span className="text-muted-foreground">{detail}</span>
            </div>
            <Progress value={value} />
        </div>
    );
}

function percent(used: number, limit?: number | null): number {
    return limit && limit > 0 ? Math.min(100, (used / limit) * 100) : 0;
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

function formatRelative(value?: string | null): string {
    if (!value) {
        return 'recently';
    }

    return new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' }).format(
        Math.round((new Date(value).getTime() - Date.now()) / 86_400_000),
        'day',
    );
}

function stageLabel(stage: string): string {
    const labels: Record<string, string> = {
        project: 'Not started',
        generate_post: 'Post',
        generate_images: 'Images',
        generate_video: 'Video',
        downloads: 'Assets ready',
        completed: 'Completed',
    };

    return labels[stage] ?? stage.replaceAll('_', ' ');
}

function tabForStage(stage: string): 'images' | 'post' | 'video' {
    if (stage === 'generate_images') {
        return 'images';
    }

    if (['generate_video', 'downloads', 'completed'].includes(stage)) {
        return 'video';
    }

    return 'post';
}
