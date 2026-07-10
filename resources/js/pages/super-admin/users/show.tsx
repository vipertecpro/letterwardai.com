import { Head, Link } from '@inertiajs/react';
import { FolderKanban, Receipt, Sparkles } from 'lucide-react';
import { DashboardStatCard } from '@/components/letterward/dashboard-stat-card';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime, formatMoney } from '@/lib/format';

type PlatformUser = {
    id: number;
    name: string;
    email: string;
    role: string;
    status: string;
    last_login_at?: string | null;
    created_at: string;
    companies: {
        id: number;
        name: string;
        status: string;
        plan_name: string;
    }[];
};

type ProjectRow = {
    id: number;
    name: string;
    status: string;
    current_step: string;
    created_at: string;
};

type UsageRow = {
    id: number;
    type: string;
    quantity: number;
    created_at: string;
};

type PaymentRow = {
    id: number;
    provider: string;
    amount: number;
    currency: string;
    status: string;
    payment_date?: string | null;
    workspace?: { name: string } | null;
};

export default function SuperAdminUserShow({
    platformUser,
    stats,
    recentProjects,
    recentUsage,
    recentPayments,
}: {
    platformUser: PlatformUser;
    stats: {
        projects: number;
        usage_events: number;
        workspace_payments: number;
    };
    recentProjects: ProjectRow[];
    recentUsage: UsageRow[];
    recentPayments: PaymentRow[];
}) {
    return (
        <>
            <Head title={platformUser.name} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {platformUser.name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {platformUser.email}
                        </p>
                    </div>
                    <Link
                        href="/super-admin/users"
                        className="text-sm font-medium underline-offset-4 hover:underline"
                    >
                        Back to users
                    </Link>
                </div>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <DashboardStatCard
                        label="Projects"
                        value={stats.projects}
                        icon={FolderKanban}
                    />
                    <DashboardStatCard
                        label="Usage events"
                        value={stats.usage_events}
                        icon={Sparkles}
                    />
                    <DashboardStatCard
                        label="Workspace payments"
                        value={stats.workspace_payments}
                        icon={Receipt}
                    />
                </section>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>User profile</CardTitle>
                        <CardDescription>
                            Read-only account and workspace context.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <Meta label="Role" value={platformUser.role} />
                        <Meta label="Status" value={platformUser.status} />
                        <Meta
                            label="Last login"
                            value={formatDateTime(platformUser.last_login_at)}
                        />
                        <Meta
                            label="Created"
                            value={formatDateTime(platformUser.created_at)}
                        />
                        <div className="rounded-lg border p-4 md:col-span-2">
                            <div className="text-xs font-medium text-muted-foreground">
                                Companies
                            </div>
                            <div className="mt-2 flex flex-wrap gap-2 text-sm">
                                {platformUser.companies.length > 0
                                    ? platformUser.companies.map((company) => (
                                          <Link
                                              key={company.id}
                                              href={`/super-admin/companies/${company.id}`}
                                              className="rounded-md border px-2 py-1 underline-offset-4 hover:underline"
                                          >
                                              {company.name} ·{' '}
                                              {company.plan_name}
                                          </Link>
                                      ))
                                    : 'No company workspace'}
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <section className="grid gap-4 xl:grid-cols-2">
                    <ActivityTable
                        title="Recent projects"
                        rows={recentProjects.map((project) => [
                            project.name,
                            project.status,
                            project.current_step,
                        ])}
                        headings={['Project', 'Status', 'Step']}
                    />
                    <ActivityTable
                        title="Recent usage"
                        rows={recentUsage.map((usage) => [
                            usage.type,
                            String(usage.quantity),
                            formatDateTime(usage.created_at),
                        ])}
                        headings={['Type', 'Quantity', 'Created']}
                    />
                    <ActivityTable
                        title="Recent workspace payments"
                        rows={recentPayments.map((payment) => [
                            payment.workspace?.name ?? 'Company',
                            payment.status,
                            formatMoney(payment.amount, payment.currency),
                            formatDateTime(payment.payment_date),
                        ])}
                        headings={['Company', 'Status', 'Amount', 'Date']}
                    />
                </section>
            </div>
        </>
    );
}

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-lg border p-4">
            <div className="text-xs font-medium text-muted-foreground">
                {label}
            </div>
            <div className="mt-2 text-sm font-medium">{value}</div>
        </div>
    );
}

function ActivityTable({
    title,
    headings,
    rows,
}: {
    title: string;
    headings: string[];
    rows: string[][];
}) {
    return (
        <Card className="rounded-lg">
            <CardHeader>
                <CardTitle>{title}</CardTitle>
            </CardHeader>
            <CardContent>
                {rows.length === 0 ? (
                    <div className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                        No records yet.
                    </div>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                {headings.map((heading) => (
                                    <TableHead key={heading}>
                                        {heading}
                                    </TableHead>
                                ))}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {rows.map((row, index) => (
                                <TableRow key={index}>
                                    {row.map((cell, cellIndex) => (
                                        <TableCell key={cellIndex}>
                                            {cell}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}
