import type { ElementType } from 'react';
import { AnimatedCounter } from '@/components/motion';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import { cn } from '@/lib/utils';

type DashboardStatCardProps = {
    label: string;
    value: number;
    icon: ElementType;
    formatter?: (value: number) => string;
    className?: string;
};

export function DashboardStatCard({
    label,
    value,
    icon: Icon,
    formatter,
    className,
}: DashboardStatCardProps) {
    return (
        <Card
            className={cn(
                'group overflow-hidden rounded-lg transition-[transform,box-shadow,border-color] duration-300 hover:-translate-y-0.5 hover:border-foreground/20 hover:shadow-sm motion-reduce:transition-none motion-reduce:hover:translate-y-0',
                className,
            )}
        >
            <div className="h-1 w-full overflow-hidden bg-muted">
                <div className="h-full w-1/2 bg-primary/70 motion-safe:animate-[pulse_1.8s_ease-in-out_infinite]" />
            </div>
            <CardHeader className="flex-row items-center justify-between gap-3 pb-2">
                <CardDescription>{label}</CardDescription>
                <Icon className="size-4 text-muted-foreground transition-transform duration-300 group-hover:scale-110" />
            </CardHeader>
            <CardContent>
                <div className="text-3xl font-semibold">
                    <AnimatedCounter value={value} formatter={formatter} />
                </div>
            </CardContent>
        </Card>
    );
}
