import { Head, Link, useForm } from '@inertiajs/react';
import { RefreshCw, ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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

type StripeStatus = {
    publishable_key_configured: boolean;
    secret_key_configured: boolean;
    webhook_secret_configured: boolean;
    default_currency?: string | null;
    webhook_url: string;
    mode?: string | null;
};

type StripeEvent = {
    id: number;
    stripe_event_id: string;
    event_type: string;
    status: string;
    error_message?: string | null;
    created_at: string;
};

export default function StripeSettings({
    stripeStatus,
    recentFailedEvents,
    latestEvent,
}: {
    stripeStatus: StripeStatus;
    recentFailedEvents: StripeEvent[];
    latestEvent?: StripeEvent | null;
}) {
    const syncForm = useForm({});

    return (
        <>
            <Head title="Stripe Configuration" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Stripe Configuration
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Review payment readiness and synchronize active
                            pricing with Stripe.
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        onClick={() =>
                            syncForm.post(
                                '/super-admin/settings/stripe/sync-plans',
                                { preserveScroll: true },
                            )
                        }
                        disabled={syncForm.processing}
                    >
                        <RefreshCw />
                        {syncForm.processing ? 'Syncing...' : 'Sync plans'}
                    </Button>
                </div>

                <Card className="rounded-lg">
                    <CardContent className="flex gap-3 p-5 text-sm text-muted-foreground">
                        <ShieldCheck className="mt-0.5 size-5 shrink-0" />
                        <p>
                            Stripe API keys and webhook secrets are configured
                            through environment variables. This screen only
                            shows readiness status.
                        </p>
                    </CardContent>
                </Card>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <StatusCard
                        label="Publishable key"
                        configured={stripeStatus.publishable_key_configured}
                    />
                    <StatusCard
                        label="Secret key"
                        configured={stripeStatus.secret_key_configured}
                    />
                    <StatusCard
                        label="Webhook secret"
                        configured={stripeStatus.webhook_secret_configured}
                    />
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardDescription>Mode</CardDescription>
                            <CardTitle className="capitalize">
                                {stripeStatus.mode ?? 'Not configured'}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                </section>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Webhook and currency</CardTitle>
                        <CardDescription>
                            Use this webhook URL in Stripe and keep the
                            configured currency aligned with plan prices.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <Meta
                            label="Webhook URL"
                            value={stripeStatus.webhook_url}
                        />
                        <Meta
                            label="Default currency"
                            value={stripeStatus.default_currency ?? 'Not set'}
                        />
                        <Meta
                            label="Latest event"
                            value={
                                latestEvent
                                    ? `${latestEvent.event_type} (${latestEvent.status})`
                                    : 'No webhook events recorded'
                            }
                        />
                        <Meta
                            label="Latest event time"
                            value={
                                latestEvent
                                    ? formatDateTime(latestEvent.created_at)
                                    : 'Not yet'
                            }
                        />
                    </CardContent>
                </Card>

                <Card className="rounded-lg">
                    <CardHeader className="flex-row items-center justify-between">
                        <div>
                            <CardTitle>Failed Stripe events</CardTitle>
                            <CardDescription>
                                Recent failed webhook events that may need
                                review.
                            </CardDescription>
                        </div>
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/super-admin/stripe-events">
                                View all events
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {recentFailedEvents.length === 0 ? (
                            <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                No failed Stripe events.
                            </div>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Event</TableHead>
                                        <TableHead>Type</TableHead>
                                        <TableHead>Error</TableHead>
                                        <TableHead>Created</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {recentFailedEvents.map((event) => (
                                        <TableRow key={event.id}>
                                            <TableCell>
                                                {event.stripe_event_id}
                                            </TableCell>
                                            <TableCell>
                                                {event.event_type}
                                            </TableCell>
                                            <TableCell className="max-w-md truncate">
                                                {event.error_message ??
                                                    'Not recorded'}
                                            </TableCell>
                                            <TableCell>
                                                {formatDateTime(
                                                    event.created_at,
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

function StatusCard({
    label,
    configured,
}: {
    label: string;
    configured: boolean;
}) {
    return (
        <Card className="rounded-lg">
            <CardHeader>
                <CardDescription>{label}</CardDescription>
                <CardTitle>
                    <Badge variant={configured ? 'default' : 'secondary'}>
                        {configured ? 'Configured' : 'Missing'}
                    </Badge>
                </CardTitle>
            </CardHeader>
        </Card>
    );
}

function Meta({ label, value }: { label: string; value: string }) {
    return (
        <div className="rounded-lg border p-4">
            <div className="text-xs font-medium text-muted-foreground">
                {label}
            </div>
            <div className="mt-2 text-sm font-medium break-all">{value}</div>
        </div>
    );
}
