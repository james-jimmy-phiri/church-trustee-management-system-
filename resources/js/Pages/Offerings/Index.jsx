import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    Banknote,
    Building2,
    GraduationCap,
    Plus,
    Table2,
    WifiOff,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, SelectInput, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { can, formatDate, formatMwk } from '../../lib/format';

export default function OfferingsIndex({
    offerings = [],
    summary = {},
    sundaySchoolBreakdown = [],
    filters = {},
    services = [],
    sundaySchoolClasses = [],
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [createOpen, setCreateOpen] = useState(false);
    const [offlineDrafts, setOfflineDrafts] = useState([]);

    const today = new Date().toISOString().slice(0, 10);
    const { data, setData, post, processing, errors, reset } = useForm({
        service_date: today,
        type: 'church_service',
        church_service_id: services[0]?.id || '',
        sunday_school_class: sundaySchoolClasses[0]?.value || 'kids',
        amount: '',
        description: '',
        duplicate_confirmed: false,
    });

    useEffect(() => {
        try {
            const saved = JSON.parse(localStorage.getItem('en_offline_offering_drafts') || '[]');
            setOfflineDrafts(Array.isArray(saved) ? saved : []);
        } catch {
            setOfflineDrafts([]);
        }
    }, []);

    function applyOfflineDraft(index) {
        const draft = offlineDrafts[index];
        if (!draft) return;
        const total = Number(draft.amount ?? (Number(draft.cash || 0) + Number(draft.mobile || 0)));
        const isSunday = String(draft.category || '').startsWith('Sunday School');
        setData((prev) => ({
            ...prev,
            service_date: draft.service_date || today,
            type: isSunday ? 'sunday_school' : 'church_service',
            amount: total > 0 ? total.toFixed(2) : '',
            description: `[${draft.category}] ${draft.notes || ''}`.trim(),
        }));
        setCreateOpen(true);
    }

    function discardOfflineDraft(index) {
        const next = offlineDrafts.filter((_, i) => i !== index);
        setOfflineDrafts(next);
        localStorage.setItem('en_offline_offering_drafts', JSON.stringify(next));
    }

    function submitOffering(e) {
        e.preventDefault();
        post('/offerings', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setCreateOpen(false);
            },
        });
    }

    function applyFilter(patch) {
        const next = { ...filters, ...patch };
        Object.keys(next).forEach((k) => {
            if (!next[k]) delete next[k];
        });
        router.get('/offerings', next, { preserveState: true, replace: true });
    }

    const dayOfWeek = data.service_date
        ? new Date(data.service_date + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'long' })
        : '';

    return (
        <AppLayout
            title="Offerings & Sunday School"
            subtitle="Record and track church service and Sunday school offering totals"
            actions={
                <div className="flex items-center gap-2">
                    {can(user, 'reports.export') && (
                        <Link href="/reports?type=offerings">
                            <Button variant="outline" size="sm" className="hidden sm:inline-flex">
                                <Table2 className="h-4 w-4" />
                                Offering Report
                            </Button>
                        </Link>
                    )}
                    {can(user, 'offerings.create') && (
                        <Button size="sm" onClick={() => setCreateOpen(true)}>
                            <Plus className="h-4 w-4" />
                            Record Offering
                        </Button>
                    )}
                </div>
            }
        >
            <Head title="Offerings" />

            {/* Offline Draft Importer Banner */}
            {offlineDrafts.length > 0 && (
                <div className="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                    <div className="flex items-center gap-2.5">
                        <WifiOff className="h-4 w-4 text-blue-700" />
                        <span>
                            <strong>{offlineDrafts.length} offline draft(s)</strong> ready to sync:{' '}
                            {offlineDrafts[0].service_date} · {offlineDrafts[0].category} (
                            {formatMwk(offlineDrafts[0].amount ?? (Number(offlineDrafts[0].cash || 0) + Number(offlineDrafts[0].mobile || 0)))})
                        </span>
                    </div>
                    <div className="flex gap-2">
                        <Button size="xs" onClick={() => applyOfflineDraft(0)}>Load into Form</Button>
                        <Button size="xs" variant="outline" onClick={() => discardOfflineDraft(0)}>Discard</Button>
                    </div>
                </div>
            )}

            {/* Top KPI Strip */}
            <div className="grid gap-4 sm:grid-cols-3">
                <div className="rounded-xl border border-slate-900 bg-slate-900 p-5 text-white shadow-xs">
                    <div className="flex items-center justify-between">
                        <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-300">Filtered Total Offerings</p>
                        <Banknote className="h-4 w-4 text-blue-400" />
                    </div>
                    <p className="mt-2.5 text-2xl font-bold tabular-nums">{formatMwk(summary.total)}</p>
                    <p className="mt-1 text-xs text-slate-400">{summary.count ?? 0} recorded entries</p>
                </div>

                <div className="rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs">
                    <div className="flex items-center justify-between">
                        <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Church Services</p>
                        <Building2 className="h-4 w-4 text-blue-600" />
                    </div>
                    <p className="mt-2.5 text-2xl font-bold tabular-nums text-slate-900">{formatMwk(summary.church_service_total)}</p>
                    <p className="mt-1 text-xs text-slate-500">First, Second, Midweek, Special</p>
                </div>

                <div className="rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs">
                    <div className="flex items-center justify-between">
                        <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sunday School</p>
                        <GraduationCap className="h-4 w-4 text-sky-600" />
                    </div>
                    <p className="mt-2.5 text-2xl font-bold tabular-nums text-slate-900">{formatMwk(summary.sunday_school_total)}</p>
                    <p className="mt-1 text-xs text-slate-500">Kids, Teenagers &amp; Adults</p>
                </div>
            </div>

            {/* Sunday School Class Breakdown Pills */}
            <div className="mt-5 grid gap-3 sm:grid-cols-3">
                {sundaySchoolBreakdown.map((cls) => (
                    <button
                        key={cls.value}
                        type="button"
                        onClick={() => applyFilter({ type: 'sunday_school', class: filters.class === cls.value ? '' : cls.value })}
                        className={`flex items-center justify-between rounded-xl border px-4 py-3 text-left transition cursor-pointer ${
                            filters.class === cls.value
                                ? 'border-sky-500 bg-sky-50/70'
                                : 'border-slate-200/80 bg-white hover:border-slate-300'
                        }`}
                    >
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">Sunday School · {cls.label}</p>
                            <p className="mt-0.5 text-base font-bold tabular-nums text-slate-900">{formatMwk(cls.total)}</p>
                        </div>
                        <Badge variant="blue">{cls.count} entries</Badge>
                    </button>
                ))}
            </div>

            {/* Main Offerings Register */}
            <Card className="mt-6">
                <CardHeader>
                    <div className="flex flex-wrap items-center gap-3">
                        <div>
                            <CardTitle>Offering Register</CardTitle>
                            <CardDescription>Church service and Sunday school offering records</CardDescription>
                        </div>
                        <div className="inline-flex rounded-lg border border-slate-200 bg-slate-100/80 p-0.5">
                            {[
                                { value: '', label: 'All' },
                                { value: 'church_service', label: 'Church Services' },
                                { value: 'sunday_school', label: 'Sunday School' },
                            ].map((t) => (
                                <button
                                    key={t.value || 'all'}
                                    type="button"
                                    onClick={() => applyFilter({ type: t.value, class: t.value === 'church_service' ? '' : filters.class })}
                                    className={`rounded-md px-3 py-1 text-xs font-medium transition cursor-pointer ${
                                        (filters.type || '') === t.value
                                            ? 'bg-white text-slate-900 shadow-xs'
                                            : 'text-slate-600 hover:text-slate-900'
                                    }`}
                                >
                                    {t.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-2">
                        <TextInput
                            type="date"
                            value={filters.from || ''}
                            onChange={(e) => applyFilter({ from: e.target.value })}
                            className="w-36"
                        />
                        <TextInput
                            type="date"
                            value={filters.until || ''}
                            onChange={(e) => applyFilter({ until: e.target.value })}
                            className="w-36"
                        />
                    </div>
                </CardHeader>

                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Date &amp; Day</th>
                                    <th className="px-5 py-3">Service / Class</th>
                                    <th className="px-5 py-3">Description</th>
                                    <th className="px-5 py-3 text-right">Total Amount</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {offerings.map((o) => (
                                    <tr key={o.id} className="hover:bg-slate-50/60">
                                        <td className="whitespace-nowrap px-5 py-3">
                                            <p className="font-medium text-slate-900">{formatDate(o.service_date)}</p>
                                            <p className="text-xs text-slate-400">{o.day_of_week}</p>
                                        </td>
                                        <td className="px-5 py-3">
                                            <Badge variant={o.type === 'sunday_school' ? 'blue' : 'blue'}>
                                                {o.category_label}
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-3 text-xs text-slate-600">
                                            {o.description || '—'}
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums text-slate-900">
                                            {formatMwk(o.amount)}
                                        </td>
                                    </tr>
                                ))}
                                {offerings.length === 0 && (
                                    <tr>
                                        <td colSpan={4} className="px-5 py-12 text-center text-sm text-slate-500">
                                            No offerings match your current filter.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            {/* Quick Offering Modal */}
            <Modal
                open={createOpen}
                onClose={() => setCreateOpen(false)}
                title="Record Offering"
                description="Fast mobile-friendly entry for church services & Sunday school"
                maxWidth="max-w-lg"
            >
                <form onSubmit={submitOffering} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Service Date" required error={errors.service_date} hint={dayOfWeek ? `Day of week: ${dayOfWeek}` : ''}>
                            <TextInput
                                type="date"
                                max={today}
                                value={data.service_date}
                                onChange={(e) => setData('service_date', e.target.value)}
                                required
                            />
                        </Field>
                        <Field label="Offering Category" required error={errors.type}>
                            <div className="grid grid-cols-2 gap-2">
                                {[
                                    { value: 'church_service', label: 'Church Service' },
                                    { value: 'sunday_school', label: 'Sunday School' },
                                ].map((opt) => (
                                    <button
                                        key={opt.value}
                                        type="button"
                                        onClick={() => setData('type', opt.value)}
                                        className={`rounded-lg border px-3 py-2 text-xs font-semibold transition cursor-pointer ${
                                            data.type === opt.value
                                                ? 'border-blue-600 bg-blue-50 text-blue-700'
                                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                        }`}
                                    >
                                        {opt.label}
                                    </button>
                                ))}
                            </div>
                        </Field>
                    </div>

                    {data.type === 'church_service' ? (
                        <Field label="Church Service" required error={errors.church_service_id}>
                            <SelectInput
                                value={data.church_service_id}
                                onChange={(e) => setData('church_service_id', e.target.value)}
                                required
                            >
                                <option value="">Select service...</option>
                                {services.map((s) => (
                                    <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                            </SelectInput>
                        </Field>
                    ) : (
                        <Field label="Sunday School Class" required error={errors.sunday_school_class}>
                            <div className="grid grid-cols-3 gap-2">
                                {sundaySchoolClasses.map((cls) => (
                                    <button
                                        key={cls.value}
                                        type="button"
                                        onClick={() => setData('sunday_school_class', cls.value)}
                                        className={`rounded-lg border px-3 py-2 text-xs font-semibold transition cursor-pointer ${
                                            data.sunday_school_class === cls.value
                                                ? 'border-sky-600 bg-sky-50 text-sky-700'
                                                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                                        }`}
                                    >
                                        {cls.label}
                                    </button>
                                ))}
                            </div>
                        </Field>
                    )}

                    <Field label="Total Offering Amount (MWK)" required error={errors.amount}>
                        <TextInput
                            type="number"
                            step="0.01"
                            min="0.01"
                            className="text-xl font-bold tabular-nums text-blue-700"
                            value={data.amount}
                            onChange={(e) => setData('amount', e.target.value)}
                            placeholder="0.00"
                            required
                        />
                    </Field>

                    <Field label="Description (Optional)" error={errors.description}>
                        <TextareaInput
                            rows={2}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                            placeholder="Optional service or offering notes..."
                        />
                    </Field>

                    {errors.duplicate_confirmed && (
                        <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                            <p className="font-semibold">{errors.duplicate_confirmed}</p>
                            <label className="mt-2 flex items-center gap-2 font-medium">
                                <input
                                    type="checkbox"
                                    checked={data.duplicate_confirmed}
                                    onChange={(e) => setData('duplicate_confirmed', e.target.checked)}
                                />
                                Confirm duplicate offering for this service/date
                            </label>
                        </div>
                    )}

                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setCreateOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving...' : 'Save Offering'}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
