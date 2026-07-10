import { Head, Link, router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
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
    projects_count: number;
};

type Filters = {
    search?: string;
    role?: string;
    status?: string;
    company?: string;
    created_from?: string;
    created_to?: string;
};

export default function SuperAdminUsersIndex({
    users,
    filters,
    roles,
    statuses,
}: {
    users: PaginatedData<PlatformUser>;
    filters: Filters;
    roles: Record<string, string>;
    statuses: Record<string, string>;
}) {
    const [localFilters, setLocalFilters] = useState<Filters>(filters);

    function submit(event: React.FormEvent) {
        event.preventDefault();

        router.get('/super-admin/users', localFilters, {
            preserveState: true,
            replace: true,
        });
    }

    function clearFilters() {
        setLocalFilters({});
        router.get(
            '/super-admin/users',
            {},
            {
                preserveState: true,
                replace: true,
            },
        );
    }

    return (
        <>
            <Head title="Users" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Users
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Review all platform users, roles, status, companies, and
                        activity.
                    </p>
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>User directory</CardTitle>
                        <CardDescription>
                            Search by user or company, then open a user for a
                            read-only activity view.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <form
                            onSubmit={submit}
                            className="grid gap-3 xl:grid-cols-[1fr_160px_160px_1fr_150px_150px_auto]"
                        >
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                                <Input
                                    value={localFilters.search ?? ''}
                                    onChange={(event) =>
                                        setLocalFilters((current) => ({
                                            ...current,
                                            search: event.target.value,
                                        }))
                                    }
                                    className="pl-9"
                                    placeholder="Search name or email"
                                />
                            </div>
                            <Select
                                value={localFilters.role || 'all'}
                                onValueChange={(value) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        role: value === 'all' ? '' : value,
                                    }))
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Role" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        All roles
                                    </SelectItem>
                                    {Object.entries(roles).map(
                                        ([value, label]) => (
                                            <SelectItem
                                                key={value}
                                                value={value}
                                            >
                                                {label}
                                            </SelectItem>
                                        ),
                                    )}
                                </SelectContent>
                            </Select>
                            <Select
                                value={localFilters.status || 'all'}
                                onValueChange={(value) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        status: value === 'all' ? '' : value,
                                    }))
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        All statuses
                                    </SelectItem>
                                    {Object.entries(statuses).map(
                                        ([value, label]) => (
                                            <SelectItem
                                                key={value}
                                                value={value}
                                            >
                                                {label}
                                            </SelectItem>
                                        ),
                                    )}
                                </SelectContent>
                            </Select>
                            <Input
                                value={localFilters.company ?? ''}
                                onChange={(event) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        company: event.target.value,
                                    }))
                                }
                                placeholder="Company"
                            />
                            <Input
                                type="date"
                                value={localFilters.created_from ?? ''}
                                onChange={(event) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        created_from: event.target.value,
                                    }))
                                }
                            />
                            <Input
                                type="date"
                                value={localFilters.created_to ?? ''}
                                onChange={(event) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        created_to: event.target.value,
                                    }))
                                }
                            />
                            <div className="flex gap-2">
                                <Button type="submit">Filter</Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    onClick={clearFilters}
                                >
                                    <X />
                                </Button>
                            </div>
                        </form>

                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>User</TableHead>
                                        <TableHead>Role</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Companies</TableHead>
                                        <TableHead>Projects</TableHead>
                                        <TableHead>Last login</TableHead>
                                        <TableHead>Created</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {users.data.map((user) => (
                                        <TableRow key={user.id}>
                                            <TableCell>
                                                <Link
                                                    href={`/super-admin/users/${user.id}`}
                                                    className="font-medium underline-offset-4 hover:underline"
                                                >
                                                    {user.name}
                                                </Link>
                                                <div className="text-xs text-muted-foreground">
                                                    {user.email}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                {roles[user.role] ?? user.role}
                                            </TableCell>
                                            <TableCell>{user.status}</TableCell>
                                            <TableCell>
                                                {user.companies.length > 0
                                                    ? user.companies
                                                          .map(
                                                              (company) =>
                                                                  company.name,
                                                          )
                                                          .join(', ')
                                                    : 'None'}
                                            </TableCell>
                                            <TableCell>
                                                {user.projects_count}
                                            </TableCell>
                                            <TableCell>
                                                {formatDateTime(
                                                    user.last_login_at,
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {formatDateTime(
                                                    user.created_at,
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
