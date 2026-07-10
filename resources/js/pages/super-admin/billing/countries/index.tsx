import { Head, useForm } from '@inertiajs/react';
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

type Country = {
    id: number;
    name: string;
    iso2: string;
    iso3?: string | null;
    currency_code: string;
    currency_symbol: string;
    locale?: string | null;
    is_active: boolean;
    is_default: boolean;
    display_order: number;
    plan_prices_count: number;
};

type Page<T> = {
    data: T[];
};

export default function CountriesIndex({
    countries,
}: {
    countries: Page<Country>;
}) {
    const form = useForm({
        name: '',
        iso2: '',
        iso3: '',
        currency_code: 'USD',
        currency_symbol: '$',
        locale: '',
        display_order: '',
        is_active: true,
        is_default: false,
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post('/super-admin/countries', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <>
            <Head title="Countries" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Countries
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Manage localized pricing regions and currencies.
                    </p>
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Create country or region</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="grid gap-4 md:grid-cols-6"
                        >
                            {[
                                ['name', 'Name'],
                                ['iso2', 'ISO2'],
                                ['currency_code', 'Currency'],
                                ['currency_symbol', 'Symbol'],
                                ['locale', 'Locale'],
                                ['display_order', 'Order'],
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
                                    checked={form.data.is_default}
                                    onCheckedChange={(checked) =>
                                        form.setData(
                                            'is_default',
                                            Boolean(checked),
                                        )
                                    }
                                />
                                Default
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
                        <CardTitle>Configured countries</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Country</TableHead>
                                    <TableHead>Currency</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Prices</TableHead>
                                    <TableHead>Order</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {countries.data.map((country) => (
                                    <TableRow key={country.id}>
                                        <TableCell>
                                            <div className="font-medium">
                                                {country.name}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {country.iso2}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {country.currency_code}{' '}
                                            {country.currency_symbol}
                                        </TableCell>
                                        <TableCell>
                                            {country.is_active
                                                ? 'Active'
                                                : 'Inactive'}
                                            {country.is_default
                                                ? ' · Default'
                                                : ''}
                                        </TableCell>
                                        <TableCell>
                                            {country.plan_prices_count}
                                        </TableCell>
                                        <TableCell>
                                            {country.display_order}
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
