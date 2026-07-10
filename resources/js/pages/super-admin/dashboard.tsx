import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    Building2,
    Eye,
    FileWarning,
    ServerCrash,
    Sparkles,
    Users,
} from 'lucide-react';
import { DashboardStatCard } from '@/components/letterward/dashboard-stat-card';
import { StaggerContainer, StaggerItem } from '@/components/motion';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime } from '@/lib/format';

type Props = {
    stats: Record<string, number>;
    systemHealth: {
        failed_asset_generations: number;
        failed_ai_requests: number;
        quota_failures: number;
        recent_system_logs: number;
    };
    recentCompanies: {
        id: number;
        name: string;
        company_email?: string | null;
        status: string;
        plan_name: string;
        created_at: string;
    }[];
    recentAiActivity: {
        id: number;
        question: string;
        model?: string | null;
        status: string;
        response_time_ms?: number | null;
        created_at: string;
        workspace?: { name: string } | null;
        user?: { name: string } | null;
    }[];
    recentAiFailures: {
        id: number;
        question: string;
        model?: string | null;
        status: string;
        error_message?: string | null;
        response_time_ms?: number | null;
        created_at: string;
        workspace?: { name: string } | null;
        user?: { name: string; email?: string | null } | null;
    }[];
    recentVideoFailures: {
        id: number;
        post_id: number;
        project_id?: number | null;
        project_name?: string | null;
        post_title?: string | null;
        title?: string | null;
        status: string;
        error_message?: string | null;
        metadata_json: string;
        created_at: string;
    }[];
    recentSystemLogs: {
        timestamp: string;
        environment: string;
        level: string;
        message: string;
        details: string;
        context?: string | null;
    }[];
};

const stats = [
    ['Companies', 'total_companies', Building2],
    ['Users', 'total_users', Users],
    ['Projects', 'total_projects', Sparkles],
    ['Generated assets', 'total_generated_assets', FileWarning],
] as const;

export default function SuperAdminDashboard({
    stats: values,
    systemHealth,
    recentCompanies,
    recentAiActivity,
    recentAiFailures,
    recentVideoFailures,
    recentSystemLogs,
}: Props) {
    const hasFailures =
        systemHealth.failed_asset_generations > 0 ||
        systemHealth.failed_ai_requests > 0 ||
        systemHealth.recent_system_logs > 0;

    return (
        <>
            <Head title="Platform Dashboard" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Platform Dashboard
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Monitor companies, users, projects, and generation
                            activity across Letterward AI.
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href="/super-admin/companies">Companies</Link>
                    </Button>
                </div>

                <StaggerContainer className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {stats.map(([label, key, Icon]) => (
                        <StaggerItem key={key}>
                            <DashboardStatCard
                                label={label}
                                value={values[key] ?? 0}
                                icon={Icon}
                            />
                        </StaggerItem>
                    ))}
                </StaggerContainer>

                <section className="grid gap-4 xl:grid-cols-[0.85fr_1.15fr]">
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ServerCrash className="size-4" />
                                System health
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            <div className="flex items-center justify-between gap-3 rounded-md border p-3">
                                <div>
                                    <p className="text-sm font-medium">
                                        Current status
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Failed jobs, AI provider failures, and
                                        recent application errors.
                                    </p>
                                </div>
                                <Badge
                                    variant={
                                        hasFailures
                                            ? 'destructive'
                                            : 'secondary'
                                    }
                                >
                                    {hasFailures ? 'Needs attention' : 'Clear'}
                                </Badge>
                            </div>

                            <div className="grid gap-2 sm:grid-cols-3">
                                <HealthMetric
                                    label="Asset failures"
                                    value={
                                        systemHealth.failed_asset_generations
                                    }
                                />
                                <HealthMetric
                                    label="AI failures"
                                    value={systemHealth.failed_ai_requests}
                                />
                                <HealthMetric
                                    label="Quota failures"
                                    value={systemHealth.quota_failures}
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <AlertTriangle className="size-4" />
                                Recent system logs
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {recentSystemLogs.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No recent warning or error logs found.
                                </p>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Timestamp</TableHead>
                                            <TableHead>Env</TableHead>
                                            <TableHead>Level</TableHead>
                                            <TableHead>Summary</TableHead>
                                            <TableHead className="text-right">
                                                Action
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {recentSystemLogs.map((log, index) => (
                                            <SystemLogRow
                                                key={`${log.timestamp}-${index}`}
                                                log={log}
                                            />
                                        ))}
                                    </TableBody>
                                </Table>
                            )}
                        </CardContent>
                    </Card>
                </section>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Recent AI failures</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {recentAiFailures.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No failed AI requests recorded.
                            </p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Company</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Prompt</TableHead>
                                        <TableHead>Error</TableHead>
                                        <TableHead>Created</TableHead>
                                        <TableHead className="text-right">
                                            Action
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {recentAiFailures.map((log) => (
                                        <TableRow key={log.id}>
                                            <TableCell>
                                                {log.workspace?.name ?? 'None'}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="destructive">
                                                    {log.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="max-w-xs truncate">
                                                {log.question}
                                            </TableCell>
                                            <TableCell className="max-w-sm truncate text-muted-foreground">
                                                {log.error_message ??
                                                    'No error message stored'}
                                            </TableCell>
                                            <TableCell>
                                                {formatDateTime(log.created_at)}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Dialog>
                                                    <DialogTrigger asChild>
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                        >
                                                            <Eye data-icon="inline-start" />
                                                            View details
                                                        </Button>
                                                    </DialogTrigger>
                                                    <AiLogDetails
                                                        log={log}
                                                        title="AI failure details"
                                                    />
                                                </Dialog>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Recent video failures</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {recentVideoFailures.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No failed generated videos recorded.
                            </p>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Project</TableHead>
                                        <TableHead>Post</TableHead>
                                        <TableHead>Video ID</TableHead>
                                        <TableHead>Error</TableHead>
                                        <TableHead>Created</TableHead>
                                        <TableHead className="text-right">
                                            Action
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {recentVideoFailures.map((video) => (
                                        <TableRow key={video.id}>
                                            <TableCell>
                                                {video.project_name ??
                                                    `Project #${video.project_id ?? 'unknown'}`}
                                            </TableCell>
                                            <TableCell className="max-w-xs truncate">
                                                {video.post_title ??
                                                    `Post #${video.post_id}`}
                                            </TableCell>
                                            <TableCell>#{video.id}</TableCell>
                                            <TableCell className="max-w-md whitespace-normal text-muted-foreground">
                                                {video.error_message ??
                                                    'No error message stored'}
                                            </TableCell>
                                            <TableCell>
                                                {formatDateTime(
                                                    video.created_at,
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Dialog>
                                                    <DialogTrigger asChild>
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                        >
                                                            <Eye data-icon="inline-start" />
                                                            View details
                                                        </Button>
                                                    </DialogTrigger>
                                                    <VideoFailureDetails
                                                        video={video}
                                                    />
                                                </Dialog>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                <section className="grid gap-4 xl:grid-cols-2">
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle>Recent companies</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Name</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Plan</TableHead>
                                        <TableHead>Created</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {recentCompanies.map((company) => (
                                        <TableRow key={company.id}>
                                            <TableCell>
                                                <Link
                                                    href={`/super-admin/companies/${company.id}`}
                                                    className="font-medium underline-offset-4 hover:underline"
                                                >
                                                    {company.name}
                                                </Link>
                                            </TableCell>
                                            <TableCell>
                                                {company.status}
                                            </TableCell>
                                            <TableCell>
                                                {company.plan_name}
                                            </TableCell>
                                            <TableCell>
                                                {formatDateTime(
                                                    company.created_at,
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle>Recent AI activity</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Company</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Prompt</TableHead>
                                        <TableHead>Created</TableHead>
                                        <TableHead>Action</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {recentAiActivity.map((log) => (
                                        <TableRow key={log.id}>
                                            <TableCell>
                                                {log.workspace?.name ?? 'None'}
                                            </TableCell>
                                            <TableCell>{log.status}</TableCell>
                                            <TableCell className="max-w-xs truncate">
                                                {log.question}
                                            </TableCell>
                                            <TableCell>
                                                {formatDateTime(log.created_at)}
                                            </TableCell>
                                            <TableCell>
                                                <Dialog>
                                                    <DialogTrigger asChild>
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                        >
                                                            <Eye data-icon="inline-start" />
                                                            View details
                                                        </Button>
                                                    </DialogTrigger>
                                                    <AiLogDetails
                                                        log={log}
                                                        title="AI activity details"
                                                    />
                                                </Dialog>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                </section>
            </div>
        </>
    );
}

function HealthMetric({ label, value }: { label: string; value: number }) {
    return (
        <div className="rounded-md border bg-muted/30 p-3">
            <p className="text-xs text-muted-foreground">{label}</p>
            <p className="mt-1 text-2xl font-semibold">{value}</p>
        </div>
    );
}

function SystemLogRow({ log }: { log: Props['recentSystemLogs'][number] }) {
    return (
        <TableRow>
            <TableCell>{log.timestamp}</TableCell>
            <TableCell>{log.environment}</TableCell>
            <TableCell>
                <Badge
                    variant={
                        log.level === 'WARNING' ? 'outline' : 'destructive'
                    }
                >
                    {log.level}
                </Badge>
            </TableCell>
            <TableCell className="max-w-md whitespace-normal">
                {log.message}
            </TableCell>
            <TableCell className="text-right">
                <Dialog>
                    <DialogTrigger asChild>
                        <Button variant="outline" size="sm">
                            <Eye data-icon="inline-start" />
                            View details
                        </Button>
                    </DialogTrigger>
                    <DialogContent className="sm:max-w-2xl">
                        <DialogHeader>
                            <DialogTitle>System log details</DialogTitle>
                            <DialogDescription>
                                Full log content is redacted before it reaches
                                this dashboard.
                            </DialogDescription>
                        </DialogHeader>
                        <div className="grid gap-4">
                            <div className="grid gap-2 rounded-md border p-3 text-xs sm:grid-cols-3">
                                <LogMeta label="Level" value={log.level} />
                                <LogMeta
                                    label="Environment"
                                    value={log.environment}
                                />
                                <LogMeta
                                    label="Timestamp"
                                    value={log.timestamp}
                                />
                            </div>
                            <LogBlock label="Message" value={log.details} />
                            {log.context ? (
                                <LogBlock label="Context" value={log.context} />
                            ) : null}
                        </div>
                    </DialogContent>
                </Dialog>
            </TableCell>
        </TableRow>
    );
}

function VideoFailureDetails({
    video,
}: {
    video: Props['recentVideoFailures'][number];
}) {
    return (
        <DialogContent className="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Video failure details</DialogTitle>
                <DialogDescription>
                    Provider metadata is sanitized before it reaches this
                    dashboard.
                </DialogDescription>
            </DialogHeader>
            <div className="grid gap-4">
                <div className="grid gap-2 rounded-md border p-3 text-xs sm:grid-cols-2">
                    <LogMeta
                        label="Project"
                        value={
                            video.project_name ??
                            `Project #${video.project_id ?? 'unknown'}`
                        }
                    />
                    <LogMeta
                        label="Post"
                        value={video.post_title ?? `Post #${video.post_id}`}
                    />
                    <LogMeta label="Video ID" value={`#${video.id}`} />
                    <LogMeta label="Status" value={video.status} />
                    <LogMeta
                        label="Created"
                        value={formatDateTime(video.created_at)}
                    />
                </div>
                {video.error_message ? (
                    <LogBlock label="Error" value={video.error_message} />
                ) : null}
                <LogBlock label="Metadata" value={video.metadata_json} />
            </div>
        </DialogContent>
    );
}

function AiLogDetails({
    log,
    title,
}: {
    log: Props['recentAiActivity'][number] | Props['recentAiFailures'][number];
    title: string;
}) {
    const errorMessage = 'error_message' in log ? log.error_message : null;

    return (
        <DialogContent className="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>
                    Full log content is redacted before it reaches this
                    dashboard.
                </DialogDescription>
            </DialogHeader>
            <div className="grid gap-4">
                <div className="grid gap-2 rounded-md border p-3 text-xs sm:grid-cols-2">
                    <LogMeta
                        label="Company"
                        value={log.workspace?.name ?? 'None'}
                    />
                    <LogMeta label="User" value={log.user?.name ?? 'System'} />
                    <LogMeta label="Model" value={log.model ?? 'Default'} />
                    <LogMeta label="Status" value={log.status} />
                    <LogMeta
                        label="Latency"
                        value={
                            log.response_time_ms
                                ? `${log.response_time_ms} ms`
                                : 'Not tracked'
                        }
                    />
                    <LogMeta
                        label="Created"
                        value={formatDateTime(log.created_at)}
                    />
                </div>
                <LogBlock label="Prompt" value={log.question} />
                {errorMessage ? (
                    <LogBlock label="Error" value={errorMessage} />
                ) : null}
            </div>
        </DialogContent>
    );
}

function LogMeta({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <p className="font-medium">{label}</p>
            <p className="text-muted-foreground">{value}</p>
        </div>
    );
}

function LogBlock({ label, value }: { label: string; value: string }) {
    return (
        <div className="grid gap-2">
            <p className="text-xs font-medium">{label}</p>
            <pre className="max-h-72 overflow-auto rounded-md border bg-muted/30 p-3 text-xs/relaxed whitespace-pre-wrap">
                {value}
            </pre>
        </div>
    );
}
