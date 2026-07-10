import { Head, Link } from '@inertiajs/react';
import { EmptyStateIllustration } from '@/components/motion';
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
import type { PaginatedData } from '@/types/letterward';

type Company = {
    id: number;
    name: string;
    email?: string | null;
    website?: string | null;
    status: string;
    plan: string;
    users_count: number;
    projects_count: number;
    creative_credits_this_month: number;
    created_at: string;
};

type Props = {
    companies: PaginatedData<Company>;
};

export default function SuperAdminCompaniesIndex({ companies }: Props) {
    return (
        <>
            <Head title="Companies" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Companies
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Manage company status, plan limits, and support
                        visibility.
                    </p>
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Company accounts</CardTitle>
                        <CardDescription>
                            No companies created yet.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {companies.data.length === 0 ? (
                            <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                <EmptyStateIllustration variant="companies" />
                                <p className="mt-4">
                                    No companies created yet.
                                </p>
                            </div>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Name</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Plan</TableHead>
                                        <TableHead>Users</TableHead>
                                        <TableHead>Projects</TableHead>
                                        <TableHead>Creative Credits</TableHead>
                                        <TableHead>Created</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {companies.data.map((company) => (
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
                                                {company.plan}
                                            </TableCell>
                                            <TableCell>
                                                {company.users_count}
                                            </TableCell>
                                            <TableCell>
                                                {company.projects_count}
                                            </TableCell>
                                            <TableCell>
                                                {
                                                    company.creative_credits_this_month
                                                }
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
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
