import { motion } from 'motion/react';
import type { HTMLMotionProps } from 'motion/react';
import type { ReactNode } from 'react';
import { motionDurations, motionEase, revealVariants } from '@/lib/motion';

type RevealProps = HTMLMotionProps<'div'> & {
    children: ReactNode;
    delay?: number;
    direction?: 'up' | 'down' | 'left' | 'right' | 'none';
    once?: boolean;
};

export function Reveal({
    children,
    delay = 0,
    direction = 'up',
    once = true,
    ...props
}: RevealProps) {
    return (
        <motion.div
            initial="hidden"
            whileInView="visible"
            viewport={{ once, margin: '-10% 0px' }}
            variants={revealVariants(direction)}
            transition={{
                duration: motionDurations.slow,
                ease: motionEase,
                delay,
            }}
            {...props}
        >
            {children}
        </motion.div>
    );
}
