import type { Variants } from 'motion/react';

export const motionDurations = {
    fast: 0.15,
    normal: 0.25,
    slow: 0.45,
    page: 0.6,
} as const;

export const motionEase = [0.22, 1, 0.36, 1] as const;

export const subtleSpring = {
    type: 'spring',
    stiffness: 280,
    damping: 30,
    mass: 0.8,
} as const;

export const fadeInVariants: Variants = {
    hidden: { opacity: 0 },
    visible: {
        opacity: 1,
        transition: {
            duration: motionDurations.normal,
            ease: motionEase,
        },
    },
};

export function revealVariants(
    direction: 'up' | 'down' | 'left' | 'right' | 'none' = 'up',
    distance = 18,
): Variants {
    const offset = {
        up: { y: distance },
        down: { y: -distance },
        left: { x: distance },
        right: { x: -distance },
        none: {},
    }[direction];

    return {
        hidden: {
            opacity: 0,
            ...offset,
        },
        visible: {
            opacity: 1,
            x: 0,
            y: 0,
            transition: {
                duration: motionDurations.slow,
                ease: motionEase,
            },
        },
    };
}

export const staggerContainerVariants: Variants = {
    hidden: {},
    visible: {
        transition: {
            staggerChildren: 0.08,
            delayChildren: 0.04,
        },
    },
};

export const staggerItemVariants: Variants = revealVariants('up', 14);

export function reducedMotionTransition(delay = 0) {
    return {
        duration: motionDurations.normal,
        ease: motionEase,
        delay,
    };
}
