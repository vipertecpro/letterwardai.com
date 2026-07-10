import { Head, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type BillingSettings = {
    default_country: string;
    default_currency: string;
    fallback_country: string;
    fallback_currency: string;
    enable_yearly_pricing: boolean;
    enable_free_trial: boolean;
    trial_days: number;
    grace_period_days: number;
    allow_country_switcher: boolean;
    require_country_change_approval: boolean;
    enable_stripe_checkout: boolean;
    enable_manual_billing: boolean;
    enable_public_pricing_page: boolean;
};

export default function BillingSettingsPage({
    billingSettings,
}: {
    billingSettings: BillingSettings;
}) {
    const form = useForm({
        default_country: billingSettings.default_country,
        default_currency: billingSettings.default_currency,
        fallback_country: billingSettings.fallback_country,
        fallback_currency: billingSettings.fallback_currency,
        trial_days: String(billingSettings.trial_days),
        grace_period_days: String(billingSettings.grace_period_days),
        enable_yearly_pricing: billingSettings.enable_yearly_pricing,
        enable_free_trial: billingSettings.enable_free_trial,
        allow_country_switcher: billingSettings.allow_country_switcher,
        require_country_change_approval:
            billingSettings.require_country_change_approval,
        enable_stripe_checkout: billingSettings.enable_stripe_checkout,
        enable_manual_billing: billingSettings.enable_manual_billing,
        enable_public_pricing_page: billingSettings.enable_public_pricing_page,
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        form.patch('/super-admin/billing-settings', { preserveScroll: true });
    }

    return (
        <>
            <Head title="Billing settings" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Billing settings
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Control pricing defaults, fallback behavior, trials, and
                        checkout availability.
                    </p>
                </div>

                <form onSubmit={submit} className="flex flex-col gap-6">
                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle>Defaults</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 md:grid-cols-4">
                            {[
                                ['default_country', 'Default country'],
                                ['default_currency', 'Default currency'],
                                ['fallback_country', 'Fallback country'],
                                ['fallback_currency', 'Fallback currency'],
                                ['trial_days', 'Trial days'],
                                ['grace_period_days', 'Grace period days'],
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
                        </CardContent>
                    </Card>

                    <Card className="rounded-lg">
                        <CardHeader>
                            <CardTitle>Behavior</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 md:grid-cols-3">
                            {[
                                [
                                    'enable_yearly_pricing',
                                    'Enable yearly pricing',
                                ],
                                ['enable_free_trial', 'Enable free trial'],
                                [
                                    'allow_country_switcher',
                                    'Allow country switcher',
                                ],
                                [
                                    'require_country_change_approval',
                                    'Require country-change approval',
                                ],
                                [
                                    'enable_stripe_checkout',
                                    'Enable Stripe checkout',
                                ],
                                [
                                    'enable_manual_billing',
                                    'Enable manual billing',
                                ],
                                [
                                    'enable_public_pricing_page',
                                    'Enable public pricing page',
                                ],
                            ].map(([key, label]) => (
                                <label
                                    key={key}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <Checkbox
                                        checked={
                                            form.data[
                                                key as keyof typeof form.data
                                            ] as boolean
                                        }
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                key as keyof typeof form.data,
                                                Boolean(checked) as never,
                                            )
                                        }
                                    />
                                    {label}
                                </label>
                            ))}
                        </CardContent>
                    </Card>

                    <div>
                        <Button disabled={form.processing}>
                            <Save data-icon="inline-start" />
                            Save settings
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
