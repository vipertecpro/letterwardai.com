import { motion } from 'motion/react';
import { motionDurations, motionEase } from '@/lib/motion';

type AnimatedProgressProps = {
    percent: number;
    label?: string;
    className?: string;
};

export function AnimatedProgress({
    percent,
    label,
    className,
}: AnimatedProgressProps) {
    const safePercent = Math.min(Math.max(percent, 0), 100);

    return (
        <div className={className}>
            {label && (
                <div className="mb-1 flex justify-between text-xs text-muted-foreground">
                    <span>{label}</span>
                    <span>{Math.round(safePercent)}%</span>
                </div>
            )}
            <div className="h-2 overflow-hidden rounded-full bg-muted">
                <motion.div
                    className="h-full bg-primary"
                    initial={{ width: 0 }}
                    animate={{ width: `${safePercent}%` }}
                    transition={{
                        duration: motionDurations.slow,
                        ease: motionEase,
                    }}
                />
            </div>
        </div>
    );
}
