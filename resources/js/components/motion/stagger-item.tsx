import { motion } from 'motion/react';
import type { HTMLMotionProps } from 'motion/react';
import type { ReactNode } from 'react';
import { staggerItemVariants } from '@/lib/motion';

type StaggerItemProps = HTMLMotionProps<'div'> & {
    children: ReactNode;
};

export function StaggerItem({ children, ...props }: StaggerItemProps) {
    return (
        <motion.div variants={staggerItemVariants} {...props}>
            {children}
        </motion.div>
    );
}
