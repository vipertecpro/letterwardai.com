import { Head, Link, useForm } from '@inertiajs/react';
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
import { formatDate, formatMoney } from '@/lib/format';

type Page<T> = { data: T[] };
type Subscription = {
    id: number;
    workspace?: { name: string; company_email?: string | null };
    plan_name_snapshot: string;
    price_snapshot?: number | null;
    currency_code?: string | null;
    billing_country_code?: string | null;
    status: string;
    provider: string;
    billing_cycle: string;
    current_period_ends_at?: string | null;
};
type Option = { id: number; name: string };
type PlanPriceOption = {
    id: number;
    monthly_amount: number;
    yearly_amount?: number | null;
    currency_code: string;
    currency_symbol: string;
    plan?: { name: string };
    country?: { name: string; iso2: string };
};

export default function SubscriptionsIndex({
    subscriptions,
    companies,
    plans,
    planPrices,
}: {
    subscriptions: Page<Subscription>;
    companies: Option[];
    plans: Option[];
    planPrices: PlanPriceOption[];
}) {
    const form = useForm({
        workspace_id: '',
        plan_id: '',
        plan_price_id: '',
        billing_country_code: '',
        currency_code: '',
        status: 'active',
        billing_cycle: 'monthly',
        current_period_ends_at: '',
        notes: '',
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post('/super-admin/subscriptions', {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title="Billing Subscriptions" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Subscriptions
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Review Stripe and manual company subscriptions.
                    </p>
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Create manual subscription</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="grid gap-4 md:grid-cols-6"
                        >
                            <div className="grid gap-2">
                                <Label>Company</Label>
                                <select
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                    value={form.data.workspace_id}
                                    onChange={(event) =>
                                        form.setData(
                                            'workspace_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Select</option>
                                    {companies.map((company) => (
                                        <option
                                            key={company.id}
                                            value={company.id}
                                        >
                                            {company.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Plan</Label>
                                <select
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                    value={form.data.plan_id}
                                    onChange={(event) =>
                                        form.setData(
                                            'plan_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Select</option>
                                    {plans.map((plan) => (
                                        <option key={plan.id} value={plan.id}>
                                            {plan.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Plan price</Label>
                                <select
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                    value={form.data.plan_price_id}
                                    onChange={(event) => {
                                        const price = planPrices.find(
                                            (item) =>
                                                String(item.id) ===
                                                event.target.value,
                                        );
                                        form.setData({
                                            ...form.data,
                                            plan_price_id: event.target.value,
                                            billing_country_code:
                                                price?.country?.iso2 ?? '',
                                            currency_code:
                                                price?.currency_code ?? '',
                                        });
                                    }}
                                >
                                    <option value="">Select</option>
                                    {planPrices.map((price) => (
                                        <option key={price.id} value={price.id}>
                                            {price.plan?.name} ·{' '}
                                            {price.country?.name ?? 'Fallback'}{' '}
                                            · {price.currency_symbol}
                                            {price.monthly_amount}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Status</Label>
                                <Input
                                    value={form.data.status}
                                    onChange={(event) =>
                                        form.setData(
                                            'status',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Period ends</Label>
                                <Input
                                    type="date"
                                    value={form.data.current_period_ends_at}
                                    onChange={(event) =>
                                        form.setData(
                                            'current_period_ends_at',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="flex items-end">
                                <Button disabled={form.processing}>
                                    Create
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardContent className="pt-6">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Company</TableHead>
                                    <TableHead>Plan</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Provider</TableHead>
                                    <TableHead>Price</TableHead>
                                    <TableHead>Period ends</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {subscriptions.data.map((subscription) => (
                                    <TableRow key={subscription.id}>
                                        <TableCell>
                                            {subscription.workspace?.name}
                                        </TableCell>
                                        <TableCell>
                                            {subscription.plan_name_snapshot}
                                        </TableCell>
                                        <TableCell>
                                            {subscription.status}
                                        </TableCell>
                                        <TableCell>
                                            {subscription.provider}
                                        </TableCell>
                                        <TableCell>
                                            {formatMoney(
                                                subscription.price_snapshot,
                                                subscription.currency_code ??
                                                    'USD',
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {formatDate(
                                                subscription.current_period_ends_at,
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/super-admin/subscriptions/${subscription.id}`}
                                                >
                                                    View
                                                </Link>
                                            </Button>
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
