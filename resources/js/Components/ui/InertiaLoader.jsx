import { useEffect, useState } from 'react';
import { router } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';

export function InertiaLoader() {
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const start = () => setLoading(true);
        const finish = () => setLoading(false);

        const offStart = router.on('start', start);
        const offFinish = router.on('finish', finish);

        return () => {
            if (typeof offStart === 'function') offStart();
            if (typeof offFinish === 'function') offFinish();
        };
    }, []);

    if (!loading) return null;

    return (
        <div className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/30 backdrop-blur-[2px]">
            <div className="flex flex-col items-center gap-3 rounded-2xl border border-slate-200 bg-white px-10 py-8 shadow-xl">
                <Loader2 className="h-9 w-9 animate-spin text-blue-600" />
                <p className="text-sm font-medium text-slate-600">Loading…</p>
            </div>
        </div>
    );
}
