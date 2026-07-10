import { Form, Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    CalendarDays,
    CheckCircle2,
    CreditCard,
    FileText,
    ReceiptText,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { formatDate, formatMoney } from '@/lib/format';
import { checkout } from '@/routes/app/billing';
import { store as storeUpgradeRequest } from '@/routes/app/billing/upgrade-requests';
import { portal as billingPortal } from '@/routes/app/settings/billing';

type Subscription = {
    id: number;
    plan_name: string;
    status: string;
    billing_cycle: string;
    provider: string;
    trial_ends_at?: string | null;
    current_period_starts_at?: string | null;
    current_period_ends_at?: string | null;
    cancelled_at?: string | null;
} | null;

type PlanOption = {
    id: number;
    name: string;
    slug: string;
    description?: string | null;
    badge_label?: string | null;
    price_monthly?: number | null;
    price_yearly?: number | null;
    currency: string;
    currency_symbol: string;
    can_checkout_monthly: boolean;
    can_checkout_yearly: boolean;
    limits: {
        max_projects?: number | null;
        monthly_ai_credits?: number | null;
        max_storage_mb?: number | null;
    };
    features: string[];
};

type Invoice = {
    id: number;
    invoice_number: string;
    status: string;
    provider: string;
    currency: string;
    total_amount: number;
    issue_date?: string | null;
    due_date?: string | null;
    paid_at?: string | null;
    hosted_invoice_url?: string | null;
    invoice_pdf?: string | null;
};

type Props = {
    workspace: {
        id: number;
        name: string;
        status: string;
        plan_name?: string | null;
        billing_country_code?: string | null;
        billing_currency_code?: string | null;
    };
    subscription: Subscription;
    paymentMethod: {
        status: 'available' | 'manual' | 'unavailable' | string;
        label: string;
    };
    stripePortal: {
        configured: boolean;
        available: boolean;
        message: string;
    };
    billingOptions: {
        yearly_pricing_enabled: boolean;
        stripe_checkout_enabled: boolean;
        manual_billing_enabled: boolean;
    };
    plans: PlanOption[];
    invoices: Invoice[];
};

type PageProps = {
    errors?: {
        billing?: string;
    };
};

export default function BillingSettings({
    workspace,
    subscription,
    paymentMethod,
    stripePortal,
    billingOptions,
    plans,
    invoices,
}: Props) {
    const { errors } = usePage<PageProps>().props;
    const currentPlan =
        subscription?.plan_name ?? workspace.plan_name ?? 'Free Trial';
    const planStatus = titleCase(subscription?.status ?? 'No subscription');
    const periodLabel = subscription
        ? titleCase(subscription.billing_cycle)
        : 'Not set';
    const renewalLabel =
        subscription?.status === 'trialing'
            ? 'Trial ends'
            : subscription?.cancelled_at
              ? 'Access ends'
              : 'Renews on';
    const renewalDate =
        subscription?.status === 'trialing'
            ? subscription.trial_ends_at
            : (subscription?.cancelled_at ??
              subscription?.current_period_ends_at);
    const paymentState = paymentMethodDisplay(paymentMethod.status);
    const portalMessage = billingPortalMessage(stripePortal.message);

    return (
        <>
            <Head title="Billing settings" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Billing"
                    description="Review the current plan, payment method, invoices, and billing actions for this workspace."
                />

                {errors?.billing ? (
                    <Card className="rounded-lg border-destructive/30 bg-destructive/5">
                        <CardContent className="flex gap-3 p-4 text-sm text-destructive">
                            <AlertCircle className="mt-0.5 size-4 shrink-0" />
                            <span>{billingPortalMessage(errors.billing)}</span>
                        </CardContent>
                    </Card>
                ) : null}

                <Card className="rounded-lg">
                    <CardHeader className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <CardTitle className="text-xl">
                                {currentPlan}
                            </CardTitle>
                            <CardDescription>
                                Current plan for {workspace.name}. Billing
                                status is based on workspace records.
                            </CardDescription>
                        </div>
                        <Badge variant={subscription ? 'secondary' : 'outline'}>
                            {planStatus}
                        </Badge>
                    </CardHeader>
                    <CardContent className="grid gap-4 lg:grid-cols-4">
                        <SummaryCard
                            icon={CreditCard}
                            label="Current plan"
                            value={currentPlan}
                            detail={planStatus}
                        />
                        <SummaryCard
                            icon={CalendarDays}
                            label={renewalLabel}
                            value={formatDate(renewalDate)}
                            detail={periodLabel}
                        />
                        <SummaryCard
                            icon={ReceiptText}
                            label="Payment method"
                            value={paymentState.label}
                            detail={paymentState.detail}
                        />
                        <SummaryCard
                            icon={FileText}
                            label="Billing period"
                            value={periodLabel}
                            detail={
                                workspace.billing_currency_code ??
                                'Currency pending'
                            }
                        />
                    </CardContent>
                </Card>

                <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_360px]">
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle>Plan details</CardTitle>
                            <CardDescription>
                                The active billing state for this workspace.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-3 md:grid-cols-2">
                            <DetailRow
                                label="Workspace"
                                value={workspace.name}
                            />
                            <DetailRow label="Plan status" value={planStatus} />
                            <DetailRow
                                label="Billing period"
                                value={periodLabel}
                            />
                            <DetailRow
                                label={renewalLabel}
                                value={formatDate(renewalDate)}
                            />
                        </CardContent>
                    </Card>

                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle>Manage billing</CardTitle>
                            <CardDescription>
                                Open billing management when it is available for
                                this workspace.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <p className="text-sm text-muted-foreground">
                                {portalMessage}
                            </p>
                            <Form
                                {...billingPortal.form()}
                                options={{ preserveScroll: true }}
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        disabled={
                                            !stripePortal.available ||
                                            processing
                                        }
                                        className="w-full"
                                    >
                                        <CreditCard data-icon="inline-start" />
                                        Manage billing
                                    </Button>
                                )}
                            </Form>
                        </CardContent>
                    </Card>
                </div>

                <Card className="rounded-lg">
                    <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <CardTitle>Plans</CardTitle>
                            <CardDescription>
                                Choose the plan that matches the campaign volume
                                this workspace needs.
                            </CardDescription>
                        </div>
                        <Badge variant="outline">
                            {billingOptions.manual_billing_enabled
                                ? 'Requests available'
                                : 'Self-service only'}
                        </Badge>
                    </CardHeader>
                    <CardContent className="grid gap-4 lg:grid-cols-3">
                        {plans.map((plan) => (
                            <PlanCard
                                key={plan.id}
                                plan={plan}
                                currentPlan={currentPlan}
                                canRequestPlan={
                                    billingOptions.manual_billing_enabled
                                }
                            />
                        ))}
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <CardTitle>Invoice history</CardTitle>
                            <CardDescription>
                                Past invoices and downloadable billing records
                                appear here when available.
                            </CardDescription>
                        </div>
                        <Badge variant="outline">
                            {invoices.length}{' '}
                            {invoices.length === 1 ? 'invoice' : 'invoices'}
                        </Badge>
                    </CardHeader>
                    <CardContent>
                        {invoices.length > 0 ? (
                            <div className="overflow-x-auto rounded-lg border">
                                <table className="w-full min-w-[720px] text-sm">
                                    <thead>
                                        <tr className="border-b bg-muted/30 text-left text-xs text-muted-foreground">
                                            <th className="py-3 pr-4 pl-4 font-medium">
                                                Invoice
                                            </th>
                                            <th className="py-3 pr-4 font-medium">
                                                Status
                                            </th>
                                            <th className="py-3 pr-4 font-medium">
                                                Amount
                                            </th>
                                            <th className="py-3 pr-4 font-medium">
                                                Issued
                                            </th>
                                            <th className="py-3 pr-4 font-medium">
                                                Due
                                            </th>
                                            <th className="py-3 pr-4 font-medium">
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {invoices.map((invoice) => (
                                            <tr
                                                key={invoice.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="py-3 pr-4 pl-4 font-medium">
                                                    {invoice.invoice_number}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    <Badge variant="outline">
                                                        {titleCase(
                                                            invoice.status,
                                                        )}
                                                    </Badge>
                                                </td>
                                                <td className="py-3 pr-4">
                                                    {formatMoney(
                                                        invoice.total_amount,
                                                        invoice.currency,
                                                    )}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    {formatDate(
                                                        invoice.issue_date,
                                                    )}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    {formatDate(
                                                        invoice.due_date,
                                                    )}
                                                </td>
                                                <td className="py-3 pr-4">
                                                    <InvoiceLink
                                                        invoice={invoice}
                                                    />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <div className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                                No invoices are available for this workspace
                                yet.
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function SummaryCard({
    detail,
    icon: Icon,
    label,
    value,
}: {
    detail: string;
    icon: LucideIcon;
    label: string;
    value: string;
}) {
    return (
        <div className="rounded-lg border bg-background p-4">
            <div className="flex items-center justify-between gap-3">
                <p className="text-xs font-medium text-muted-foreground uppercase">
                    {label}
                </p>
                <Icon className="size-4 text-muted-foreground" />
            </div>
            <p className="mt-5 text-lg font-semibold">{value}</p>
            <p className="mt-1 text-xs text-muted-foreground">{detail}</p>
        </div>
    );
}

function DetailRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-lg border bg-background p-4">
            <p className="text-xs font-medium text-muted-foreground uppercase">
                {label}
            </p>
            <p className="mt-2 font-medium">{value}</p>
        </div>
    );
}

function PlanCard({
    canRequestPlan,
    currentPlan,
    plan,
}: {
    canRequestPlan: boolean;
    currentPlan: string;
    plan: PlanOption;
}) {
    const isCurrent = currentPlan.toLowerCase() === plan.name.toLowerCase();
    const canCheckout = plan.can_checkout_monthly || plan.can_checkout_yearly;
    const checkoutCycle = plan.can_checkout_monthly ? 'monthly' : 'yearly';
    const requestForm = useForm({
        requested_plan_id: plan.id,
        message: '',
    });

    function submitPlanRequest(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        requestForm.post(storeUpgradeRequest.url(), {
            preserveScroll: true,
        });
    }

    return (
        <div className="flex min-h-full flex-col rounded-lg border bg-background p-4">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <h3 className="font-semibold">{plan.name}</h3>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {plan.description}
                    </p>
                </div>
                {isCurrent ? (
                    <Badge variant="secondary">Current plan</Badge>
                ) : plan.badge_label ? (
                    <Badge variant="outline">{plan.badge_label}</Badge>
                ) : null}
            </div>

            <p className="mt-5 text-2xl font-semibold">
                {plan.price_monthly === 0
                    ? 'Free'
                    : formatMoney(plan.price_monthly, plan.currency)}
                {plan.price_monthly !== 0 ? (
                    <span className="text-sm font-normal text-muted-foreground">
                        /month
                    </span>
                ) : null}
            </p>

            <div className="mt-4 grid gap-2 text-xs">
                <LimitRow
                    label="Projects"
                    value={formatLimit(plan.limits.max_projects)}
                />
                <LimitRow
                    label="Creative Credits"
                    value={`${formatLimit(plan.limits.monthly_ai_credits)} / month`}
                />
                <LimitRow
                    label="Storage"
                    value={formatStorageLimit(plan.limits.max_storage_mb)}
                />
            </div>

            <ul className="mt-4 grid gap-2 text-sm text-muted-foreground">
                {plan.features.map((feature) => (
                    <li key={feature} className="flex gap-2">
                        <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                        <span>{feature}</span>
                    </li>
                ))}
            </ul>

            <div className="mt-auto grid gap-2 pt-5">
                {canCheckout && !isCurrent ? (
                    <Form
                        {...checkout.form({ plan: plan.id })}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="billing_cycle"
                                    value={checkoutCycle}
                                />
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full"
                                >
                                    Choose plan
                                </Button>
                            </>
                        )}
                    </Form>
                ) : canRequestPlan && !isCurrent ? (
                    <form onSubmit={submitPlanRequest} className="grid gap-2">
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={
                                requestForm.processing ||
                                requestForm.recentlySuccessful
                            }
                            className="w-full"
                        >
                            {requestForm.processing
                                ? 'Sending request...'
                                : requestForm.recentlySuccessful
                                  ? 'Request sent'
                                  : 'Request plan change'}
                        </Button>
                        {requestForm.errors.requested_plan_id ? (
                            <p className="text-xs text-destructive">
                                {requestForm.errors.requested_plan_id}
                            </p>
                        ) : null}
                    </form>
                ) : (
                    <Button variant="outline" disabled className="w-full">
                        {isCurrent ? 'Current plan' : 'Not available'}
                    </Button>
                )}
            </div>
        </div>
    );
}

function LimitRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-center justify-between rounded-md border bg-surface-muted px-3 py-2">
            <span className="text-muted-foreground">{label}</span>
            <span className="font-medium text-foreground">{value}</span>
        </div>
    );
}

function InvoiceLink({ invoice }: { invoice: Invoice }) {
    const href = invoice.hosted_invoice_url ?? invoice.invoice_pdf;

    if (!href) {
        return <span className="text-muted-foreground">Not available</span>;
    }

    return (
        <Button asChild variant="outline" size="sm">
            <Link href={href} target="_blank" rel="noreferrer">
                View invoice
                <ArrowUpRight data-icon="inline-end" />
            </Link>
        </Button>
    );
}

function formatLimit(value?: number | null): string {
    if (value === null || value === undefined) {
        return 'Unlimited';
    }

    return new Intl.NumberFormat().format(value);
}

function formatStorageLimit(value?: number | null): string {
    if (value === null || value === undefined) {
        return 'Unlimited';
    }

    if (value >= 1024 && value % 1024 === 0) {
        return `${new Intl.NumberFormat().format(value / 1024)} GB`;
    }

    return `${formatLimit(value)} MB`;
}

function billingPortalMessage(message: string): string {
    if (message.includes('Stripe billing portal')) {
        return 'Billing management is not configured for this workspace yet.';
    }

    if (message.includes('Stripe customer')) {
        return 'Billing management is not attached to this workspace yet.';
    }

    if (message.includes('Stripe')) {
        return 'Manage payment method, invoices, and plan changes from the billing portal.';
    }

    return message;
}

function paymentMethodDisplay(status: string): {
    label: string;
    detail: string;
} {
    return matchStatus(status, {
        available: {
            label: 'Ready',
            detail: 'Portal available',
        },
        manual: {
            label: 'Manual billing',
            detail: 'Handled by support',
        },
        unavailable: {
            label: 'Not set',
            detail: 'Needs setup',
        },
    });
}

function matchStatus<T>(value: string, labels: Record<string, T>): T {
    return labels[value] ?? labels.unavailable;
}

function titleCase(value: string): string {
    return value
        .replaceAll('_', ' ')
        .split(' ')
        .filter(Boolean)
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}
