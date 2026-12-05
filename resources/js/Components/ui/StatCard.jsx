export function StatCard({ title, value, subtitle, icon: Icon, tone = 'blue' }) {
    const tones = {
        blue: 'bg-blue-50 text-blue-600',
        slate: 'bg-slate-100 text-slate-700',
        amber: 'bg-amber-50 text-amber-600',
        rose: 'bg-rose-50 text-rose-600',
        sky: 'bg-sky-50 text-sky-600',
        purple: 'bg-violet-50 text-violet-600',
    };

    return (
        <div className="rounded-xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:border-slate-300">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="truncate text-xs font-semibold uppercase tracking-wider text-slate-500">{title}</p>
                    <p className="mt-2 truncate text-2xl font-bold tracking-tight text-slate-900">{value}</p>
                    {subtitle && <p className="mt-1 truncate text-xs text-slate-500">{subtitle}</p>}
                </div>
                {Icon && (
                    <div className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${tones[tone] || tones.blue}`}>
                        <Icon className="h-5 w-5" />
                    </div>
                )}
            </div>
        </div>
    );
}
