import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export function NativeSelect({
    className,
    ...props
}: ComponentProps<'select'>) {
    return (
        <select
            className={cn(
                'h-10 max-w-full min-w-0 rounded-xl border border-input bg-card px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50',
                className,
            )}
            {...props}
        />
    );
}

export function NativeTextarea({
    className,
    ...props
}: ComponentProps<'textarea'>) {
    return (
        <textarea
            className={cn(
                'min-h-32 w-full min-w-0 rounded-xl border border-input bg-card px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring',
                className,
            )}
            {...props}
        />
    );
}
