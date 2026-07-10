import { motion } from 'motion/react';
import type { HTMLMotionProps } from 'motion/react';
import type { ReactNode } from 'react';
import { subtleSpring } from '@/lib/motion';
import { cn } from '@/lib/utils';

type FloatingCardProps = HTMLMotionProps<'div'> & {
    children: ReactNode;
};

export function FloatingCard({
    children,
    className,
    ...props
}: FloatingCardProps) {
    return (
        <motion.div
            whileHover={{ y: -4, scale: 1.01 }}
            transition={subtleSpring}
            className={cn('will-change-transform', className)}
            {...props}
        >
            {children}
        </motion.div>
    );
}
