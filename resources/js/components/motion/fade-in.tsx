import { motion } from 'motion/react';
import type { HTMLMotionProps } from 'motion/react';
import type { ReactNode } from 'react';
import { fadeInVariants, motionDurations, motionEase } from '@/lib/motion';

type FadeInProps = HTMLMotionProps<'div'> & {
    children: ReactNode;
    delay?: number;
    once?: boolean;
};

export function FadeIn({
    children,
    delay = 0,
    once = true,
    ...props
}: FadeInProps) {
    return (
        <motion.div
            variants={fadeInVariants}
            initial="hidden"
            whileInView="visible"
            viewport={{ once, margin: '-10% 0px' }}
            transition={{
                duration: motionDurations.normal,
                ease: motionEase,
                delay,
            }}
            {...props}
        >
            {children}
        </motion.div>
    );
}
