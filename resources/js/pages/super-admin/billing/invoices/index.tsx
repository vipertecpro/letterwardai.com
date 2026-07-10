import { Head, useForm } from '@inertiajs/react';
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
type Invoice = {
    id: number;
    workspace?: { name: string };
    invoice_number: string;
    status: string;
    provider: string;
    currency: string;
    total_amount: number;
    due_date?: string | null;
};
type Option = { id: number; name: string };

export default function InvoicesIndex({
    invoices,
    companies,
}: {
    invoices: Page<Invoice>;
    companies: Option[];
}) {
    const form = useForm({
        workspace_id: '',
        subtotal_amount: '',
        total_amount: '',
        due_date: '',
        notes: '',
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.post('/super-admin/invoices', { preserveScroll: true });
    }

    return (
        <>
            <Head title="Billing Invoices" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Invoices
                </h1>
                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Create manual invoice</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="grid gap-4 md:grid-cols-5"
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
                                <Label>Subtotal</Label>
                                <Input
                                    type="number"
                                    value={form.data.subtotal_amount}
                                    onChange={(event) =>
                                        form.setData(
                                            'subtotal_amount',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Total</Label>
                                <Input
                                    type="number"
                                    value={form.data.total_amount}
                                    onChange={(event) =>
                                        form.setData(
                                            'total_amount',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label>Due date</Label>
                                <Input
                                    type="date"
                                    value={form.data.due_date}
                                    onChange={(event) =>
                                        form.setData(
                                            'due_date',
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
                                    <TableHead>Invoice</TableHead>
                                    <TableHead>Company</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Total</TableHead>
                                    <TableHead>Due</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {invoices.data.map((invoice) => (
                                    <TableRow key={invoice.id}>
                                        <TableCell>
                                            {invoice.invoice_number}
                                        </TableCell>
                                        <TableCell>
                                            {invoice.workspace?.name}
                                        </TableCell>
                                        <TableCell>{invoice.status}</TableCell>
                                        <TableCell>
                                            {formatMoney(
                                                invoice.total_amount,
                                                invoice.currency,
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {formatDate(invoice.due_date)}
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
