import { Head, Link, router, useForm } from '@inertiajs/react';
import { Copy, Edit, Plus, RefreshCw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type Plan = {
    id: number;
    name: string;
    slug: string;
    badge_label?: string | null;
    display_order: number;
    max_users?: number | null;
    max_projects?: number | null;
    monthly_ai_credits?: number | null;
    is_active: boolean;
    is_public: boolean;
    is_featured: boolean;
    is_custom: boolean;
    subscriptions_count: number;
    prices_count: number;
    features_count: number;
    created_at?: string;
};

type Page<T> = {
    data: T[];
};

export default function PlansIndex({
    plans,
    filters = {},
}: {
    plans: Page<Plan>;
    filters?: Record<string, string>;
}) {
    const syncForm = useForm({});
    const filterForm = useForm({
        search: filters.search ?? '',
    });

    function filter(event: React.FormEvent) {
        event.preventDefault();
        router.get('/super-admin/plans', filterForm.data, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title="Plans" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Plans
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Manage plan visibility, limits, features, prices,
                            and Stripe product mappings.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href="/super-admin/plans/create">
                                <Plus data-icon="inline-start" />
                                Create plan
                            </Link>
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() =>
                                syncForm.post(
                                    '/super-admin/plans/sync-stripe',
                                    { preserveScroll: true },
                                )
                            }
                            disabled={syncForm.processing}
                        >
                            <RefreshCw data-icon="inline-start" />
                            Sync Stripe
                        </Button>
                    </div>
                </div>

                <Card className="rounded-lg">
                    <CardContent className="pt-6">
                        <form
                            onSubmit={filter}
                            className="flex flex-col gap-3 md:flex-row md:items-end"
                        >
                            <div className="grid gap-2 md:w-80">
                                <Label htmlFor="search">Search</Label>
                                <Input
                                    id="search"
                                    value={filterForm.data.search}
                                    onChange={(event) =>
                                        filterForm.setData(
                                            'search',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <Button>Apply filters</Button>
                        </form>
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Plan catalog</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Plan</TableHead>
                                    <TableHead>Badge</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Limits</TableHead>
                                    <TableHead>Pricing</TableHead>
                                    <TableHead>Subscriptions</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {plans.data.map((plan) => (
                                    <TableRow key={plan.id}>
                                        <TableCell>
                                            <div className="font-medium">
                                                {plan.name}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {plan.slug} · order{' '}
                                                {plan.display_order}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {plan.badge_label ?? '—'}
                                        </TableCell>
                                        <TableCell>
                                            <div className="text-sm">
                                                {plan.is_active
                                                    ? 'Active'
                                                    : 'Inactive'}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {plan.is_public
                                                    ? 'Public'
                                                    : 'Private'}
                                                {plan.is_featured
                                                    ? ' · Featured'
                                                    : ''}
                                                {plan.is_custom
                                                    ? ' · Custom'
                                                    : ''}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            {plan.max_users ?? 'Custom'} users ·{' '}
                                            {plan.max_projects ?? 'Custom'}{' '}
                                            projects ·{' '}
                                            {plan.monthly_ai_credits ??
                                                'Custom'}{' '}
                                            Creative Credits
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            {plan.prices_count} prices ·{' '}
                                            {plan.features_count} features
                                        </TableCell>
                                        <TableCell>
                                            {plan.subscriptions_count}
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    asChild
                                                >
                                                    <Link
                                                        href={`/super-admin/plans/${plan.id}/edit`}
                                                    >
                                                        <Edit data-icon="inline-start" />
                                                        Edit
                                                    </Link>
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.post(
                                                            `/super-admin/plans/${plan.id}/duplicate`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <Copy data-icon="inline-start" />
                                                    Duplicate
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
