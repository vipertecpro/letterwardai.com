import { motion } from 'motion/react';
import type { HTMLMotionProps } from 'motion/react';
import type { ReactNode } from 'react';
import { staggerContainerVariants } from '@/lib/motion';

type StaggerContainerProps = HTMLMotionProps<'div'> & {
    children: ReactNode;
    once?: boolean;
};

export function StaggerContainer({
    children,
    once = true,
    ...props
}: StaggerContainerProps) {
    return (
        <motion.div
            initial="hidden"
            whileInView="visible"
            viewport={{ once, margin: '-10% 0px' }}
            variants={staggerContainerVariants}
            {...props}
        >
            {children}
        </motion.div>
    );
}
