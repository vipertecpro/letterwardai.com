import {
    BarChart3,
    Building2,
    CreditCard,
    Layers,
    ListChecks,
    Receipt,
    Sparkles,
} from 'lucide-react';
import { motion } from 'motion/react';
import { cn } from '@/lib/utils';

export type EmptyStateVariant =
    | 'assets'
    | 'projects'
    | 'campaigns'
    | 'invoices'
    | 'payments'
    | 'ai-logs'
    | 'audit-logs'
    | 'stripe-events'
    | 'companies'
    | 'subscriptions';

const icons = {
    assets: Sparkles,
    projects: Sparkles,
    campaigns: Sparkles,
    invoices: Receipt,
    payments: CreditCard,
    'ai-logs': BarChart3,
    'audit-logs': ListChecks,
    'stripe-events': Layers,
    companies: Building2,
    subscriptions: CreditCard,
} satisfies Record<EmptyStateVariant, typeof Sparkles>;

type EmptyStateIllustrationProps = {
    variant: EmptyStateVariant;
    className?: string;
};

export function EmptyStateIllustration({
    variant,
    className,
}: EmptyStateIllustrationProps) {
    const Icon = icons[variant];

    return (
        <div
            className={cn(
                'relative mx-auto flex size-20 items-center justify-center',
                className,
            )}
            aria-hidden="true"
        >
            <motion.div
                className="absolute inset-0 border border-dashed border-muted-foreground/30"
                whileHover={{
                    rotate: 3,
                    scale: 1.03,
                }}
                transition={{
                    duration: 0.24,
                    ease: 'easeInOut',
                }}
            />
            <div className="relative flex size-12 items-center justify-center border bg-background shadow-sm">
                <Icon className="size-6 text-muted-foreground" />
            </div>
        </div>
    );
}
