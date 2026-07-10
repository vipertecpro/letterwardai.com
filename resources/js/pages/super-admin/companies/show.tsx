import { Head } from '@inertiajs/react';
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
import { formatDateTime } from '@/lib/format';

type Props = {
    company: {
        id: number;
        name: string;
        company_email?: string | null;
        company_website?: string | null;
        status: string;
        plan_name: string;
        max_users: number;
        max_projects: number;
        monthly_ai_credits: number;
        max_storage_mb: number;
        max_generated_assets?: number | null;
        users_count: number;
        projects_count: number;
    };
    users: {
        id: number;
        name: string;
        email: string;
        status: string;
        created_at: string;
    }[];
    projects: {
        id: number;
        name: string;
        status: string;
        current_step: string;
        created_at: string;
    }[];
    usage: {
        id: number;
        type: string;
        quantity: number;
        created_at: string;
    }[];
};

export default function SuperAdminCompanyShow({
    company,
    users,
    projects,
    usage,
}: Props) {
    return (
        <>
            <Head title={company.name} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {company.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {company.status} workspace on {company.plan_name}
                    </p>
                </div>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardDescription>Users</CardDescription>
                            <CardTitle>
                                {company.users_count} / {company.max_users}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardDescription>Projects</CardDescription>
                            <CardTitle>
                                {company.projects_count} /{' '}
                                {company.max_projects}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardDescription>Creative Credits</CardDescription>
                            <CardTitle>{company.monthly_ai_credits}</CardTitle>
                        </CardHeader>
                    </Card>
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardDescription>Storage limit</CardDescription>
                            <CardTitle>{company.max_storage_mb} MB</CardTitle>
                        </CardHeader>
                    </Card>
                </section>

                <section className="grid gap-4 xl:grid-cols-3">
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle>Users</CardTitle>
                            <CardDescription>
                                Recent workspace users.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Name</TableHead>
                                        <TableHead>Status</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {users.map((user) => (
                                        <TableRow key={user.id}>
                                            <TableCell>{user.name}</TableCell>
                                            <TableCell>{user.status}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle>Projects</CardTitle>
                            <CardDescription>
                                Recent company projects.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Name</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Step</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {projects.map((project) => (
                                        <TableRow key={project.id}>
                                            <TableCell>
                                                {project.name}
                                            </TableCell>
                                            <TableCell>
                                                {project.status}
                                            </TableCell>
                                            <TableCell>
                                                {project.current_step}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle>Usage</CardTitle>
                            <CardDescription>
                                Recent usage records.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Type</TableHead>
                                        <TableHead>Quantity</TableHead>
                                        <TableHead>Created</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {usage.map((record) => (
                                        <TableRow key={record.id}>
                                            <TableCell>{record.type}</TableCell>
                                            <TableCell>
                                                {record.quantity}
                                            </TableCell>
                                            <TableCell>
                                                {formatDateTime(
                                                    record.created_at,
                                                )}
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
