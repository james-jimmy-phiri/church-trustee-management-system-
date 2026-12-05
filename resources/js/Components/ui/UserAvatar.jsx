import { useState } from 'react';

const cn = (...parts) => parts.filter(Boolean).join(' ');

const SIZES = {
    xs: 'h-7 w-7 text-[10px]',
    sm: 'h-9 w-9 text-xs',
    md: 'h-11 w-11 text-sm',
    lg: 'h-20 w-20 text-2xl',
    xl: 'h-28 w-28 text-4xl',
};

/**
 * Circular user avatar — shows the uploaded photo or initials fallback.
 * Pass either `user` ({ name, avatar_url }) or `src` + `name` directly.
 */
export function UserAvatar({ user, src, name, size = 'md', className = '' }) {
    const [failed, setFailed] = useState(false);
    const image = (src ?? user?.avatar_url ?? null) && !failed ? (src ?? user?.avatar_url) : null;
    const label = name ?? user?.name ?? 'U';
    const initials = label
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');

    const sizeClass = SIZES[size] || SIZES.md;

    if (image) {
        return (
            <img
                src={image}
                alt={label}
                onError={() => setFailed(true)}
                className={cn('shrink-0 rounded-full object-cover ring-2 ring-white/70', sizeClass, className)}
            />
        );
    }

    return (
        <div
            className={cn(
                'flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-blue-700 font-bold text-white shadow-sm',
                sizeClass,
                className
            )}
            aria-label={label}
        >
            {initials || 'U'}
        </div>
    );
}
