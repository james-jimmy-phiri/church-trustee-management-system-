export function Badge({ children, variant = 'slate', className = '' }) {
    const variants = {
        blue: 'bg-blue-50 text-blue-700 ring-blue-600/20',
        amber: 'bg-amber-50 text-amber-700 ring-amber-600/20',
        rose: 'bg-rose-50 text-rose-700 ring-rose-600/20',
        sky: 'bg-sky-50 text-sky-700 ring-sky-600/20',
        purple: 'bg-violet-50 text-violet-700 ring-violet-600/20',
        slate: 'bg-slate-100 text-slate-700 ring-slate-500/20',
    };

    return (
        <span
            className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset ${
                variants[variant] || variants.slate
            } ${className}`}
        >
            {children}
        </span>
    );
}
