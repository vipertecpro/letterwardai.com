import type { HTMLAttributes } from 'react';
import { Reveal } from '@/components/motion';
import { cn } from '@/lib/utils';

export default function InputError({
    message,
    className = '',
    ...props
}: HTMLAttributes<HTMLParagraphElement> & { message?: string }) {
    return message ? (
        <Reveal direction="none" className={className}>
            <p
                {...props}
                className={cn('text-sm text-red-600 dark:text-red-400')}
            >
                {message}
            </p>
        </Reveal>
    ) : null;
}
