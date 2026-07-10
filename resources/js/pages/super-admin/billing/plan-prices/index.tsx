import { Head, router, useForm } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';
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

type Option = {
    id: number;
    name: string;
    slug?: string;
    iso2?: string;
    currency_code?: string;
    currency_symbol?: string;
};

type PlanPrice = {
    id: number;
    plan?: { name: string; slug: string };
    country?: { name: string; iso2: string } | null;
    currency_code: string;
    currency_symbol: string;
    monthly_amount: number;
    yearly_amount?: number | null;
    is_active: boolean;
    is_public: boolean;
    stripe_monthly_price_id?: string | null;
    stripe_yearly_price_id?: string | null;
};

type Page<T> = {
    data: T[];
};

export default function PlanPricesIndex({
    prices,
    plans,
    countries,
}: {
    prices: Page<PlanPrice>;
    plans: Option[];
    countries: Option[];
}) {
    const form = useForm({
        plan_id: '',
        country_id: '',
        region_code: '',
        currency_code: 'USD',
        currency_symbol: '$',
        monthly_amount: '',
        yearly_amount: '',
        monthly_compare_at_amount: '',
        yearly_compare_at_amount: '',
        is_active: true,
        is_public: true,
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post('/super-admin/plan-prices', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <>
            <Head title="Plan prices" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Plan prices
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Manage country-specific localized prices and Stripe
                        price IDs.
                    </p>
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Create price</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="grid gap-4 md:grid-cols-6"
                        >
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
                                <Label>Country</Label>
                                <select
                                    className="h-9 rounded-md border bg-background px-3 text-sm"
                                    value={form.data.country_id}
                                    onChange={(event) => {
                                        const country = countries.find(
                                            (item) =>
                                                String(item.id) ===
                                                event.target.value,
                                        );
                                        form.setData({
                                            ...form.data,
                                            country_id: event.target.value,
                                            currency_code:
                                                country?.currency_code ??
                                                form.data.currency_code,
                                            currency_symbol:
                                                country?.currency_symbol ??
                                                form.data.currency_symbol,
                                        });
                                    }}
                                >
                                    <option value="">Fallback</option>
                                    {countries.map((country) => (
                                        <option
                                            key={country.id}
                                            value={country.id}
                                        >
                                            {country.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            {[
                                ['currency_code', 'Currency'],
                                ['currency_symbol', 'Symbol'],
                                ['monthly_amount', 'Monthly'],
                                ['yearly_amount', 'Yearly'],
                            ].map(([key, label]) => (
                                <div key={key} className="grid gap-2">
                                    <Label htmlFor={key}>{label}</Label>
                                    <Input
                                        id={key}
                                        value={
                                            form.data[
                                                key as keyof typeof form.data
                                            ] as string
                                        }
                                        onChange={(event) =>
                                            form.setData(
                                                key as keyof typeof form.data,
                                                event.target.value as never,
                                            )
                                        }
                                    />
                                </div>
                            ))}
                            <label className="flex items-end gap-2 pb-2 text-sm">
                                <Checkbox
                                    checked={form.data.is_public}
                                    onCheckedChange={(checked) =>
                                        form.setData(
                                            'is_public',
                                            Boolean(checked),
                                        )
                                    }
                                />
                                Public
                            </label>
                            <div className="flex items-end">
                                <Button disabled={form.processing}>
                                    Create
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Configured prices</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Plan</TableHead>
                                    <TableHead>Country</TableHead>
                                    <TableHead>Monthly</TableHead>
                                    <TableHead>Yearly</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Stripe</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {prices.data.map((price) => (
                                    <TableRow key={price.id}>
                                        <TableCell>
                                            {price.plan?.name}
                                        </TableCell>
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
                                        <TableCell className="max-w-48 truncate text-xs">
                                            {price.stripe_monthly_price_id ??
                                                'Not synced'}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    router.post(
                                                        `/super-admin/plan-prices/${price.id}/sync-stripe`,
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <RefreshCw data-icon="inline-start" />
                                                Sync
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
