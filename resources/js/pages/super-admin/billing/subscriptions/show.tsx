import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDate, formatMoney } from '@/lib/format';

type Subscription = {
    id: number;
    plan_name_snapshot: string;
    price_snapshot?: number | null;
    currency_code?: string | null;
    billing_country_code?: string | null;
    status: string;
    provider: string;
    billing_cycle: string;
    stripe_subscription_id?: string | null;
    trial_ends_at?: string | null;
    current_period_starts_at?: string | null;
    current_period_ends_at?: string | null;
    workspace?: { name: string; company_email?: string | null };
};

export default function SubscriptionShow({
    subscription,
}: {
    subscription: Subscription;
}) {
    return (
        <>
            <Head title={`Subscription #${subscription.id}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Subscription #{subscription.id}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {subscription.workspace?.name} ·{' '}
                            {subscription.status}
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href="/super-admin/subscriptions">Back</Link>
                    </Button>
                </div>

                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle>Subscription details</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-3">
                        <Detail
                            label="Company"
                            value={subscription.workspace?.name}
                        />
                        <Detail
                            label="Plan"
                            value={subscription.plan_name_snapshot}
                        />
                        <Detail
                            label="Price snapshot"
                            value={formatMoney(
                                subscription.price_snapshot,
                                subscription.currency_code ?? 'USD',
                            )}
                        />
                        <Detail
                            label="Country"
                            value={subscription.billing_country_code}
                        />
                        <Detail
                            label="Cycle"
                            value={subscription.billing_cycle}
                        />
                        <Detail
                            label="Provider"
                            value={subscription.provider}
                        />
                        <Detail
                            label="Stripe subscription"
                            value={subscription.stripe_subscription_id}
                        />
                        <Detail
                            label="Trial ends"
                            value={formatDate(subscription.trial_ends_at)}
                        />
                        <Detail
                            label="Current period"
                            value={`${formatDate(subscription.current_period_starts_at)} - ${formatDate(subscription.current_period_ends_at)}`}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

function Detail({ label, value }: { label: string; value?: string | null }) {
    return (
        <div>
            <div className="text-xs font-medium text-muted-foreground">
                {label}
            </div>
            <div className="mt-1 text-sm">{value || 'Not set'}</div>
        </div>
    );
}
