import { Head, Link, router, useForm } from '@inertiajs/react';
import { Plus, RefreshCw, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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
import { formatMoney } from '@/lib/format';
import { PlanForm } from './_plan-form';

type Feature = {
    id: number;
    label: string;
    description?: string | null;
    is_highlighted: boolean;
    is_available: boolean;
    display_order: number;
};

type Price = {
    id: number;
    country?: { name: string; iso2: string } | null;
    currency_code: string;
    monthly_amount: number;
    yearly_amount?: number | null;
    stripe_monthly_price_id?: string | null;
    stripe_yearly_price_id?: string | null;
    is_active: boolean;
    is_public: boolean;
};

type Plan = {
    id: number;
    name: string;
    slug: string;
    features: Feature[];
    prices: Price[];
    subscriptions_count: number;
};

export default function PlansEdit({ plan }: { plan: Plan }) {
    const featureForm = useForm({
        label: '',
        description: '',
        display_order: '',
        is_highlighted: false,
        is_available: true,
    });
    const syncForm = useForm({ plan_id: plan.id });

    function addFeature(event: React.FormEvent) {
        event.preventDefault();
        featureForm.post(`/super-admin/plans/${plan.id}/features`, {
            preserveScroll: true,
            onSuccess: () => featureForm.reset(),
        });
    }

    return (
        <>
            <Head title={`Edit ${plan.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Edit {plan.name}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {plan.slug} · {plan.subscriptions_count}{' '}
                            subscriptions
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href="/super-admin/plans">Back</Link>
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
                            Sync this plan
                        </Button>
                    </div>
                </div>

                <PlanForm plan={plan} />

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Pricing card features</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-5">
                        <form
                            onSubmit={addFeature}
                            className="grid gap-4 md:grid-cols-5"
                        >
                            <div className="grid gap-2 md:col-span-2">
                                <Label htmlFor="feature-label">Label</Label>
                                <Input
                                    id="feature-label"
                                    value={featureForm.data.label}
                                    onChange={(event) =>
                                        featureForm.setData(
                                            'label',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="feature-order">Order</Label>
                                <Input
                                    id="feature-order"
                                    type="number"
                                    value={featureForm.data.display_order}
                                    onChange={(event) =>
                                        featureForm.setData(
                                            'display_order',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <label className="flex items-end gap-2 pb-2 text-sm">
                                <Checkbox
                                    checked={featureForm.data.is_highlighted}
                                    onCheckedChange={(checked) =>
                                        featureForm.setData(
                                            'is_highlighted',
                                            Boolean(checked),
                                        )
                                    }
                                />
                                Highlight
                            </label>
                            <div className="flex items-end">
                                <Button disabled={featureForm.processing}>
                                    <Plus data-icon="inline-start" />
                                    Add feature
                                </Button>
                            </div>
                        </form>

                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Feature</TableHead>
                                    <TableHead>Order</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {plan.features.map((feature) => (
                                    <TableRow key={feature.id}>
                                        <TableCell>{feature.label}</TableCell>
                                        <TableCell>
                                            {feature.display_order}
                                        </TableCell>
                                        <TableCell>
                                            {feature.is_available
                                                ? 'Available'
                                                : 'Unavailable'}
                                            {feature.is_highlighted
                                                ? ' · Highlighted'
                                                : ''}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.delete(
                                                        `/super-admin/plans/${plan.id}/features/${feature.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Trash2 data-icon="inline-start" />
                                                Delete
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Country prices</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Country</TableHead>
                                    <TableHead>Monthly</TableHead>
                                    <TableHead>Yearly</TableHead>
                                    <TableHead>Visibility</TableHead>
                                    <TableHead>Stripe</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {plan.prices.map((price) => (
                                    <TableRow key={price.id}>
                                        <TableCell>
                                            {price.country?.name ?? 'Fallback'}
                                        </TableCell>
                                        <TableCell>
                                            {formatMoney(
                                                price.monthly_amount,
                                                price.currency_code,
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {formatMoney(
                                                price.yearly_amount,
                                                price.currency_code,
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {price.is_active
                                                ? 'Active'
                                                : 'Inactive'}
                                            {price.is_public
                                                ? ' · Public'
                                                : ' · Private'}
                                        </TableCell>
                                        <TableCell className="text-xs">
                                            {price.stripe_monthly_price_id ??
                                                'Not synced'}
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
