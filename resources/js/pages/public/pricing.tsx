import { Head, router, usePage } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import {
    AnimatedCounter,
    Reveal,
    SpotlightCard,
    StaggerContainer,
    StaggerItem,
} from '@/components/motion';
import { SectionHeading } from '@/components/public/section-heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';
import { login } from '@/routes';

type CountryOption = {
    name: string;
    iso2: string;
    currency_code: string;
    currency_symbol: string;
    label?: string;
};

type BillingPlan = {
    id: number;
    slug: string;
    name: string;
    short_description?: string | null;
    description?: string | null;
    badge_label?: string | null;
    is_featured: boolean;
    is_custom: boolean;
    price: string;
    plan_price_id?: number | null;
    monthly_amount?: number | null;
    yearly_amount?: number | null;
    currency_code?: string | null;
    currency_symbol?: string | null;
    features: {
        id: number;
        label: string;
        description?: string | null;
        is_highlighted: boolean;
        is_available: boolean;
    }[];
};

const visiblePlanSlugs = ['free-trial', 'starter', 'business'];

type SharedProps = {
    auth?: {
        user?: unknown;
    };
    workspace?: {
        can_view_usage?: boolean;
    } | null;
    countries: CountryOption[];
    selectedCountry: CountryOption;
    billingPlans: BillingPlan[];
};

export default function Pricing({
    countries,
    selectedCountry,
    billingPlans = [],
}: SharedProps) {
    const { auth, workspace } = usePage<SharedProps>().props;
    const isCompanyAdmin = workspace?.can_view_usage === true;
    const visiblePlans = billingPlans.filter((plan) =>
        visiblePlanSlugs.includes(plan.slug),
    );

    function countryChanged(country: string) {
        router.get('/pricing', { country }, { preserveScroll: true });
    }

    function subscribe(plan: BillingPlan) {
        if (auth?.user && isCompanyAdmin && !plan.is_custom) {
            router.post(`/app/billing/checkout/${plan.id}`, {
                country: selectedCountry.iso2,
                plan_price_id: plan.plan_price_id,
                billing_cycle: 'monthly',
            });

            return;
        }

        router.visit(login());
    }

    return (
        <>
            <Head title="Pricing">
                <meta
                    name="description"
                    content="Review Letterward AI pricing for campaign projects, generated posts, image concepts, video drafts, and downloadable assets."
                />
            </Head>

            <section className="border-b bg-muted/25 px-4 py-16 md:px-6 lg:py-20">
                <div className="mx-auto max-w-7xl">
                    <Reveal className="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                        <SectionHeading
                            eyebrow="Pricing"
                            title="Choose the studio plan that fits your campaign output."
                            description="Letterward AI shows three plans only: Free Trial, Starter, and Business. Prices stay localized by billing country."
                        />
                        <div className="letterward-scroll-reveal flex flex-col gap-2">
                            <span className="text-sm font-medium">
                                Pricing for {selectedCountry.name} —{' '}
                                {selectedCountry.currency_code}
                            </span>
                            <Select
                                value={selectedCountry.iso2}
                                onValueChange={countryChanged}
                            >
                                <SelectTrigger className="w-64">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectGroup>
                                        {countries.map((country) => (
                                            <SelectItem
                                                key={country.iso2}
                                                value={country.iso2}
                                            >
                                                {country.label ??
                                                    `${country.name} — ${country.currency_code}`}
                                            </SelectItem>
                                        ))}
                                    </SelectGroup>
                                </SelectContent>
                            </Select>
                        </div>
                    </Reveal>

                    <div className="mt-8 grid gap-3 rounded-lg border bg-background p-4 text-sm text-muted-foreground md:grid-cols-4">
                        {[
                            'Project brief',
                            'Generated post',
                            'Image concepts',
                            'Video draft',
                        ].map((step, index) => (
                            <div
                                key={step}
                                className="flex items-center gap-3 rounded-md bg-muted/40 p-3"
                            >
                                <span className="grid size-7 place-items-center rounded-full border bg-background text-xs font-medium text-foreground">
                                    {index + 1}
                                </span>
                                <span>{step}</span>
                            </div>
                        ))}
                    </div>

                    <StaggerContainer className="mt-10 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {visiblePlans.map((plan) => (
                            <StaggerItem
                                key={plan.slug}
                                className="letterward-card-motion"
                            >
                                <SpotlightCard
                                    className={cn(
                                        'letterward-surface-card flex h-full flex-col p-6',
                                        plan.is_featured &&
                                            'ring-1 ring-foreground/20',
                                    )}
                                >
                                    <div className="flex items-start justify-between gap-4">
                                        <div>
                                            <h2 className="text-xl font-semibold">
                                                {plan.name}
                                            </h2>
                                            <p className="mt-2 text-sm text-muted-foreground">
                                                {plan.short_description ??
                                                    plan.description}
                                            </p>
                                        </div>
                                        {(plan.badge_label ||
                                            plan.is_featured) && (
                                            <Badge variant="secondary">
                                                {plan.badge_label ?? 'Featured'}
                                            </Badge>
                                        )}
                                    </div>

                                    <p className="mt-6 min-h-9 text-3xl font-semibold">
                                        {typeof plan.monthly_amount ===
                                            'number' && plan.currency_code ? (
                                            <>
                                                {plan.currency_symbol}
                                                <AnimatedCounter
                                                    key={`${selectedCountry.iso2}-${plan.id}`}
                                                    value={plan.monthly_amount}
                                                />
                                                <span className="text-sm font-normal text-muted-foreground">
                                                    /month
                                                </span>
                                            </>
                                        ) : (
                                            plan.price
                                        )}
                                    </p>

                                    <Button
                                        className="mt-6"
                                        variant={
                                            plan.is_custom
                                                ? 'outline'
                                                : 'default'
                                        }
                                        onClick={() => subscribe(plan)}
                                    >
                                        {auth?.user &&
                                        isCompanyAdmin &&
                                        !plan.is_custom
                                            ? 'Subscribe'
                                            : pricingCta(plan)}
                                    </Button>

                                    <ul className="mt-6 flex flex-col gap-3 text-sm">
                                        {plan.features.map((feature) => (
                                            <li
                                                key={feature.id}
                                                className="flex gap-2"
                                            >
                                                {feature.is_available ? (
                                                    <Check className="text-muted-foreground" />
                                                ) : (
                                                    <X className="text-muted-foreground" />
                                                )}
                                                <span
                                                    className={cn(
                                                        feature.is_highlighted &&
                                                            'font-medium',
                                                    )}
                                                >
                                                    {feature.label}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                </SpotlightCard>
                            </StaggerItem>
                        ))}
                    </StaggerContainer>

                    <p className="mt-6 text-sm text-muted-foreground">
                        Secure subscription payments are handled through Stripe.
                        If a plan is unavailable for checkout in your country,
                        Letterward AI will guide you to support.
                    </p>
                </div>
            </section>
        </>
    );
}

function pricingCta(plan: BillingPlan): string {
    if (plan.slug === 'free-trial') {
        return 'Start Free Trial';
    }

    if (plan.slug === 'starter') {
        return 'Start with Starter';
    }

    return 'Choose Business';
}
