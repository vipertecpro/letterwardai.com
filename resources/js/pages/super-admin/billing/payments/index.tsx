import { Head, router, useForm } from '@inertiajs/react';
import { Plus, Search, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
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
import { formatDate, formatMoney } from '@/lib/format';
import type { PaginatedData } from '@/types/letterward';

type Payment = {
    id: number;
    workspace?: { name: string };
    invoice?: { invoice_number: string };
    recorder?: { name: string } | null;
    provider: string;
    provider_payment_id?: string | null;
    amount: number;
    currency: string;
    payment_method: string;
    transaction_reference?: string | null;
    status: string;
    payment_date?: string | null;
};

type OpenInvoice = {
    id: number;
    invoice_number: string;
    total_amount: number;
    currency: string;
    status: string;
    workspace?: { name: string };
};

type CompanyOption = {
    id: number;
    name: string;
};

type Total = {
    status?: string;
    currency: string;
    count: number;
    total_amount: number;
};

type Filters = {
    company?: string;
    provider?: string;
    status?: string;
    currency?: string;
    payment_method?: string;
    date_from?: string;
    date_to?: string;
    invoice?: string;
    reference?: string;
};

export default function PaymentsIndex({
    payments,
    openInvoices,
    companies,
    filters,
    totals,
}: {
    payments: PaginatedData<Payment>;
    openInvoices: OpenInvoice[];
    companies: CompanyOption[];
    filters: Filters;
    totals: {
        by_status: Total[];
        received_by_currency: Total[];
        received_this_month_by_currency: Total[];
    };
}) {
    const [localFilters, setLocalFilters] = useState<Filters>(filters);
    const [recordOpen, setRecordOpen] = useState(false);
    const form = useForm({
        invoice_id: '',
        amount: '',
        currency: 'INR',
        payment_method: 'bank_transfer',
        transaction_reference: '',
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();

        form.post(`/super-admin/invoices/${form.data.invoice_id}/payments`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setRecordOpen(false);
            },
        });
    }

    function submitFilters(event: React.FormEvent) {
        event.preventDefault();

        router.get('/super-admin/payments', localFilters, {
            preserveState: true,
            replace: true,
        });
    }

    function clearFilters() {
        setLocalFilters({});
        router.get(
            '/super-admin/payments',
            {},
            {
                preserveState: true,
                replace: true,
            },
        );
    }

    return (
        <>
            <Head title="Billing Payments" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Payments
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Track payment records, received totals, and manual
                            billing collections across all companies.
                        </p>
                    </div>
                    <Dialog open={recordOpen} onOpenChange={setRecordOpen}>
                        <DialogTrigger asChild>
                            <Button>
                                <Plus />
                                Record manual payment
                            </Button>
                        </DialogTrigger>
                        <DialogContent className="sm:max-w-lg">
                            <DialogHeader>
                                <DialogTitle>Record manual payment</DialogTitle>
                                <DialogDescription>
                                    Add a confirmed offline payment against an
                                    open invoice.
                                </DialogDescription>
                            </DialogHeader>
                            <form onSubmit={submit} className="grid gap-4">
                                <div className="grid gap-2">
                                    <Label>Invoice</Label>
                                    <Select
                                        value={form.data.invoice_id}
                                        onValueChange={(value) => {
                                            const invoice = openInvoices.find(
                                                (item) =>
                                                    String(item.id) === value,
                                            );

                                            form.setData({
                                                ...form.data,
                                                invoice_id: value,
                                                amount: invoice
                                                    ? String(
                                                          invoice.total_amount,
                                                      )
                                                    : form.data.amount,
                                                currency:
                                                    invoice?.currency ??
                                                    form.data.currency,
                                            });
                                        }}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Select invoice" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {openInvoices.map((invoice) => (
                                                <SelectItem
                                                    key={invoice.id}
                                                    value={String(invoice.id)}
                                                >
                                                    {invoice.invoice_number} ·{' '}
                                                    {invoice.workspace?.name ??
                                                        'Company'}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="grid gap-4 md:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label>Amount</Label>
                                        <Input
                                            type="number"
                                            value={form.data.amount}
                                            onChange={(event) =>
                                                form.setData(
                                                    'amount',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label>Currency</Label>
                                        <Input
                                            value={form.data.currency}
                                            onChange={(event) =>
                                                form.setData(
                                                    'currency',
                                                    event.target.value.toUpperCase(),
                                                )
                                            }
                                        />
                                    </div>
                                </div>
                                <div className="grid gap-2">
                                    <Label>Payment method</Label>
                                    <Input
                                        value={form.data.payment_method}
                                        onChange={(event) =>
                                            form.setData(
                                                'payment_method',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label>Reference</Label>
                                    <Input
                                        value={form.data.transaction_reference}
                                        onChange={(event) =>
                                            form.setData(
                                                'transaction_reference',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </div>
                                <DialogFooter>
                                    <Button
                                        disabled={
                                            form.processing ||
                                            form.data.invoice_id === ''
                                        }
                                    >
                                        {form.processing
                                            ? 'Recording...'
                                            : 'Record payment'}
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>
                </div>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <TotalCard
                        title="Received"
                        totals={totals.received_by_currency}
                    />
                    <TotalCard
                        title="Received this month"
                        totals={totals.received_this_month_by_currency}
                    />
                    <StatusTotalCard
                        title="Pending"
                        status="pending"
                        totals={totals.by_status}
                    />
                    <StatusTotalCard
                        title="Failed or refunded"
                        status={['failed', 'refunded']}
                        totals={totals.by_status}
                    />
                </section>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Payment filters</CardTitle>
                        <CardDescription>
                            Narrow the payment list without changing totals
                            across currencies.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submitFilters}
                            className="grid gap-3 xl:grid-cols-[180px_140px_140px_120px_150px_150px_150px_1fr_auto]"
                        >
                            <Select
                                value={localFilters.company || 'all'}
                                onValueChange={(value) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        company: value === 'all' ? '' : value,
                                    }))
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Company" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        All companies
                                    </SelectItem>
                                    {companies.map((company) => (
                                        <SelectItem
                                            key={company.id}
                                            value={String(company.id)}
                                        >
                                            {company.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <FilterInput
                                value={localFilters.provider}
                                inputLabel="Provider"
                                onChange={(value) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        provider: value,
                                    }))
                                }
                            />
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
                                    {[
                                        'pending',
                                        'confirmed',
                                        'failed',
                                        'refunded',
                                    ].map((status) => (
                                        <SelectItem key={status} value={status}>
                                            {status}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <FilterInput
                                value={localFilters.currency}
                                inputLabel="Currency"
                                onChange={(value) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        currency: value.toUpperCase(),
                                    }))
                                }
                            />
                            <FilterInput
                                value={localFilters.payment_method}
                                inputLabel="Method"
                                onChange={(value) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        payment_method: value,
                                    }))
                                }
                            />
                            <Input
                                type="date"
                                value={localFilters.date_from ?? ''}
                                onChange={(event) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        date_from: event.target.value,
                                    }))
                                }
                            />
                            <Input
                                type="date"
                                value={localFilters.date_to ?? ''}
                                onChange={(event) =>
                                    setLocalFilters((current) => ({
                                        ...current,
                                        date_to: event.target.value,
                                    }))
                                }
                            />
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground" />
                                <Input
                                    value={localFilters.reference ?? ''}
                                    onChange={(event) =>
                                        setLocalFilters((current) => ({
                                            ...current,
                                            reference: event.target.value,
                                        }))
                                    }
                                    className="pl-9"
                                    placeholder="Reference or provider ID"
                                />
                            </div>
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
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Payment records</CardTitle>
                        <CardDescription>
                            Confirmed totals above include only payment records
                            with confirmed status.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Company</TableHead>
                                    <TableHead>Invoice</TableHead>
                                    <TableHead>Provider</TableHead>
                                    <TableHead>Method</TableHead>
                                    <TableHead>Reference</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Amount</TableHead>
                                    <TableHead>Date</TableHead>
                                    <TableHead>Recorded by</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {payments.data.map((payment) => (
                                    <TableRow key={payment.id}>
                                        <TableCell>
                                            {payment.workspace?.name ??
                                                'Company'}
                                        </TableCell>
                                        <TableCell>
                                            {payment.invoice?.invoice_number ??
                                                'No invoice'}
                                        </TableCell>
                                        <TableCell>
                                            {payment.provider}
                                        </TableCell>
                                        <TableCell>
                                            {payment.payment_method}
                                        </TableCell>
                                        <TableCell>
                                            {payment.transaction_reference ??
                                                payment.provider_payment_id ??
                                                'Not recorded'}
                                        </TableCell>
                                        <TableCell>{payment.status}</TableCell>
                                        <TableCell>
                                            {formatMoney(
                                                payment.amount,
                                                payment.currency,
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {formatDate(payment.payment_date)}
                                        </TableCell>
                                        <TableCell>
                                            {payment.recorder?.name ?? 'System'}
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

function TotalCard({ title, totals }: { title: string; totals: Total[] }) {
    return (
        <Card className="rounded-lg">
            <CardHeader>
                <CardDescription>{title}</CardDescription>
                <CardTitle className="text-xl">
                    {totals.length === 0
                        ? 'No payments'
                        : totals
                              .map((total) =>
                                  formatMoney(
                                      Number(total.total_amount),
                                      total.currency,
                                  ),
                              )
                              .join(' · ')}
                </CardTitle>
            </CardHeader>
        </Card>
    );
}

function StatusTotalCard({
    title,
    status,
    totals,
}: {
    title: string;
    status: string | string[];
    totals: Total[];
}) {
    const statuses = Array.isArray(status) ? status : [status];
    const matchingTotals = totals.filter((total) =>
        statuses.includes(total.status ?? ''),
    );

    return <TotalCard title={title} totals={matchingTotals} />;
}

function FilterInput({
    value,
    inputLabel,
    onChange,
}: {
    value?: string;
    inputLabel: string;
    onChange: (value: string) => void;
}) {
    return (
        <Input
            value={value ?? ''}
            placeholder={inputLabel}
            onChange={(event) => onChange(event.target.value)}
        />
    );
}
