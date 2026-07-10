import { useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type PlanFormValues = {
    name: string;
    slug: string;
    short_description: string;
    description: string;
    badge_label: string;
    display_order: string;
    trial_days: string;
    price_monthly: string;
    price_yearly: string;
    currency: string;
    billing_type: string;
    stripe_product_id: string;
    max_users: string;
    max_projects: string;
    monthly_ai_credits: string;
    max_storage_mb: string;
    max_generated_assets: string;
    max_video_minutes: string;
    ai_enabled: boolean;
    post_generation_enabled: boolean;
    image_generation_enabled: boolean;
    video_generation_enabled: boolean;
    asset_downloads_enabled: boolean;
    priority_queue_enabled: boolean;
    priority_support_enabled: boolean;
    multi_platform_publishing_enabled: boolean;
    team_collaboration_enabled: boolean;
    is_active: boolean;
    is_public: boolean;
    is_featured: boolean;
    is_custom: boolean;
};

type Plan = Partial<PlanFormValues> & {
    id?: number;
};

const limitFields: Array<[keyof PlanFormValues, string]> = [
    ['max_users', 'Max users'],
    ['max_projects', 'Max projects'],
    ['monthly_ai_credits', 'Creative Credits/month'],
    ['max_storage_mb', 'Storage MB'],
    ['max_generated_assets', 'Generated assets'],
    ['max_video_minutes', 'Video minutes'],
];

const toggleFields: Array<[keyof PlanFormValues, string]> = [
    ['ai_enabled', 'AI enabled'],
    ['post_generation_enabled', 'AI post generation'],
    ['image_generation_enabled', 'AI image generation'],
    ['video_generation_enabled', 'AI video generation'],
    ['asset_downloads_enabled', 'Download assets'],
    ['priority_queue_enabled', 'Priority queue'],
    ['priority_support_enabled', 'Priority support'],
    ['multi_platform_publishing_enabled', 'Multi-platform publishing'],
    ['team_collaboration_enabled', 'Team collaboration'],
];

function value(
    plan: Plan | undefined,
    key: keyof PlanFormValues,
    fallback = '',
) {
    const current = plan?.[key];

    return current === null || current === undefined
        ? fallback
        : String(current);
}

export function PlanForm({ plan }: { plan?: Plan }) {
    const form = useForm<PlanFormValues>({
        name: value(plan, 'name'),
        slug: value(plan, 'slug'),
        short_description: value(plan, 'short_description'),
        description: value(plan, 'description'),
        badge_label: value(plan, 'badge_label'),
        display_order: value(plan, 'display_order', '0'),
        trial_days: value(plan, 'trial_days'),
        price_monthly: value(plan, 'price_monthly'),
        price_yearly: value(plan, 'price_yearly'),
        currency: value(plan, 'currency', 'INR'),
        billing_type: value(plan, 'billing_type', 'subscription'),
        stripe_product_id: value(plan, 'stripe_product_id'),
        max_users: value(plan, 'max_users'),
        max_projects: value(plan, 'max_projects', '10'),
        monthly_ai_credits: value(plan, 'monthly_ai_credits', '100'),
        max_storage_mb: value(plan, 'max_storage_mb'),
        max_generated_assets: value(plan, 'max_generated_assets'),
        max_video_minutes: value(plan, 'max_video_minutes'),
        ai_enabled: plan?.ai_enabled ?? true,
        post_generation_enabled: plan?.post_generation_enabled ?? true,
        image_generation_enabled: plan?.image_generation_enabled ?? true,
        video_generation_enabled: plan?.video_generation_enabled ?? true,
        asset_downloads_enabled: plan?.asset_downloads_enabled ?? true,
        priority_queue_enabled: plan?.priority_queue_enabled ?? false,
        priority_support_enabled: plan?.priority_support_enabled ?? false,
        multi_platform_publishing_enabled:
            plan?.multi_platform_publishing_enabled ?? false,
        team_collaboration_enabled: plan?.team_collaboration_enabled ?? false,
        is_active: plan?.is_active ?? true,
        is_public: plan?.is_public ?? true,
        is_featured: plan?.is_featured ?? false,
        is_custom: plan?.is_custom ?? false,
    });

    function submit(event: React.FormEvent) {
        event.preventDefault();

        if (plan?.id) {
            form.patch(`/super-admin/plans/${plan.id}`, {
                preserveScroll: true,
            });

            return;
        }

        form.post('/super-admin/plans');
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-6">
            <Card className="rounded-lg">
                <CardHeader>
                    <CardTitle>Overview</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-2">
                    {[
                        ['name', 'Name'],
                        ['slug', 'Slug'],
                        ['short_description', 'Short description'],
                        ['badge_label', 'Badge label'],
                        ['display_order', 'Display order'],
                        ['trial_days', 'Trial days'],
                        ['currency', 'Legacy currency'],
                        ['price_monthly', 'Legacy monthly amount'],
                        ['price_yearly', 'Legacy yearly amount'],
                        ['billing_type', 'Billing type'],
                        ['stripe_product_id', 'Stripe product ID'],
                    ].map(([key, label]) => (
                        <div key={key} className="grid gap-2">
                            <Label htmlFor={key}>{label}</Label>
                            <Input
                                id={key}
                                value={
                                    form.data[
                                        key as keyof PlanFormValues
                                    ] as string
                                }
                                onChange={(event) =>
                                    form.setData(
                                        key as keyof PlanFormValues,
                                        event.target.value as never,
                                    )
                                }
                            />
                        </div>
                    ))}
                    <div className="grid gap-2 md:col-span-2">
                        <Label htmlFor="description">Description</Label>
                        <Textarea
                            id="description"
                            value={form.data.description}
                            onChange={(event) =>
                                form.setData('description', event.target.value)
                            }
                        />
                    </div>
                </CardContent>
            </Card>

            <Card className="rounded-lg">
                <CardHeader>
                    <CardTitle>Limits</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 md:grid-cols-3">
                    {limitFields.map(([key, label]) => (
                        <div key={key} className="grid gap-2">
                            <Label htmlFor={key}>{label}</Label>
                            <Input
                                id={key}
                                type="number"
                                min="0"
                                value={form.data[key] as string}
                                onChange={(event) =>
                                    form.setData(
                                        key,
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
                    <CardTitle>Visibility and features</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-3 md:grid-cols-3">
                    {[
                        ['is_active', 'Active'],
                        ['is_public', 'Public'],
                        ['is_featured', 'Featured'],
                        ['is_custom', 'Custom plan'],
                        ...toggleFields,
                    ].map(([key, label]) => (
                        <label
                            key={key}
                            className="flex items-center gap-2 text-sm"
                        >
                            <Checkbox
                                checked={
                                    form.data[
                                        key as keyof PlanFormValues
                                    ] as boolean
                                }
                                onCheckedChange={(checked) =>
                                    form.setData(
                                        key as keyof PlanFormValues,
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
                    Save plan
                </Button>
            </div>
        </form>
    );
}
