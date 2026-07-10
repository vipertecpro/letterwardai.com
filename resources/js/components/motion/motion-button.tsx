import { motion } from 'motion/react';
import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { subtleSpring } from '@/lib/motion';

type MotionButtonProps = ComponentProps<typeof Button> & {
    lift?: boolean;
};

export function MotionButton({
    lift = true,
    children,
    ...props
}: MotionButtonProps) {
    return (
        <motion.div
            whileHover={lift ? { y: -1, scale: 1.01 } : undefined}
            whileTap={{ y: 0, scale: 0.99 }}
            transition={subtleSpring}
        >
            <Button {...props}>{children}</Button>
        </motion.div>
    );
}
