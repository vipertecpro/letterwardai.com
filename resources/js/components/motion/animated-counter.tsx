import { useEffect, useState } from 'react';

type AnimatedCounterProps = {
    value: number;
    duration?: number;
    formatter?: (value: number) => string;
};

export function AnimatedCounter({
    value,
    duration = 700,
    formatter = (current) => Math.round(current).toLocaleString(),
}: AnimatedCounterProps) {
    const [displayValue, setDisplayValue] = useState(0);

    useEffect(() => {
        const startValue = 0;
        const delta = value - startValue;
        const startedAt = performance.now();
        let frame = 0;

        function tick(now: number) {
            const progress = Math.min((now - startedAt) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);

            setDisplayValue(startValue + delta * eased);

            if (progress < 1) {
                frame = requestAnimationFrame(tick);
            }
        }

        frame = requestAnimationFrame(tick);

        return () => cancelAnimationFrame(frame);
    }, [value, duration]);

    return <>{formatter(displayValue)}</>;
}
