import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AlertTriangle, ArrowRight, Flag, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent } from '../../Components/ui/Card';
import { Field, SelectInput, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { StatCard } from '../../Components/ui/StatCard';
import { can, formatDate, formatMwk } from '../../lib/format';

export default function PledgesIndex({ campaigns = [] }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [open, setOpen] = useState(false);
    const [statusFilter, setStatusFilter] = useState('all');
    const [search, setSearch] = useState('');

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        category: 'Building',
        opened_on: new Date().toISOString().slice(0, 10),
        due_on: '',
        target_amount: '',
        description: '',
    });

    function submit(e) {
        e.preventDefault();
        post('/pledges', {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    }

    const activeCampaigns = campaigns.filter((c) => !c.is_voided);
    const totalTarget = activeCampaigns.reduce((s, c) => s + Number(c.target_amount || 0), 0);
    const totalPledged = activeCampaigns.reduce((s, c) => s + Number(c.total_pledged || 0), 0);
    const totalCollected = activeCampaigns.reduce((s, c) => s + Number(c.total_collected || 0), 0);
    const totalBalance = activeCampaigns.reduce((s, c) => s + Number(c.fund_balance || 0), 0);

    const filtered = campaigns.filter((c) => {
        if (statusFilter === 'open' && (c.status !== 'open' || c.is_voided)) return false;
        if (statusFilter === 'overdue' && (!c.is_overdue || c.is_voided)) return false;
        if (statusFilter === 'closed' && c.status !== 'closed' && c.status !== 'completed') return false;
        if (search && !c.name.toLowerCase().includes(search.toLowerCase()) && !c.category.toLowerCase().includes(search.toLowerCase())) {
            return false;
        }
        return true;
    });

    return (
        <AppLayout
            title="Pledge Campaigns"
            subtitle="Track dedicated campaigns, member commitments, instalments, and numbered receipts"
            actions={
                can(user, 'pledges.create') && (
                    <Button size="sm" onClick={() => setOpen(true)}>
                        <Plus className="h-4 w-4" />
                        New Campaign
                    </Button>
                )
            }
        >
            <Head title="Pledge Campaigns" />

            {/* Summary KPIs */}
            <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard title="Combined Target" value={formatMwk(totalTarget)} subtitle={`${activeCampaigns.length} campaigns`} tone="slate" />
                <StatCard title="Total Pledged" value={formatMwk(totalPledged)} subtitle="Member commitments" tone="blue" />
                <StatCard title="Total Collected" value={formatMwk(totalCollected)} subtitle="All instalment payments" tone="blue" />
                <StatCard title="Available Funds" value={formatMwk(totalBalance)} subtitle="Net after campaign expenses" tone="blue" />
            </div>

            {/* Filter & Search Bar */}
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-lg border border-slate-200 bg-white p-0.5 shadow-xs">
                    {[
                        { value: 'all', label: 'All' },
                        { value: 'open', label: 'Open' },
                        { value: 'overdue', label: 'Overdue' },
                        { value: 'closed', label: 'Closed' },
                    ].map((opt) => (
                        <button
                            key={opt.value}
                            type="button"
                            onClick={() => setStatusFilter(opt.value)}
                            className={`rounded-md px-3 py-1.5 text-xs font-medium transition cursor-pointer ${
                                statusFilter === opt.value ? 'bg-slate-900 text-white' : 'text-slate-600 hover:text-slate-900'
                            }`}
                        >
                            {opt.label}
                        </button>
                    ))}
                </div>

                <div className="relative w-full sm:w-64">
                    <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                    <TextInput
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search campaign or category..."
                        className="pl-9"
                    />
                </div>
            </div>

            <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                {filtered.map((c) => (
                    <Card key={c.id} className="flex flex-col justify-between transition hover:border-blue-300">
                        <CardContent className="space-y-4">
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <Badge variant="slate">{c.category}</Badge>
                                        {c.is_voided ? (
                                            <Badge variant="rose">Voided</Badge>
                                        ) : c.is_overdue ? (
                                            <Badge variant="rose">
                                                <AlertTriangle className="h-3 w-3" />
                                                Overdue
                                            </Badge>
                                        ) : (
                                            <Badge variant={c.status === 'open' ? 'blue' : 'slate'}>{c.status_label}</Badge>
                                        )}
                                    </div>
                                    <h3 className="mt-2 text-lg font-bold text-slate-900">{c.name}</h3>
                                    {c.description && <p className="mt-1 line-clamp-2 text-xs text-slate-500">{c.description}</p>}
                                </div>
                                <Flag className="h-5 w-5 shrink-0 text-blue-600" />
                            </div>

                            <div>
                                <div className="mb-1.5 flex items-center justify-between text-xs font-medium">
                                    <span className="text-slate-500">Collected vs Target</span>
                                    <span className="tabular-nums text-blue-700">{c.pct}%</span>
                                </div>
                                <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div className="h-full rounded-full bg-blue-600 transition-all" style={{ width: `${c.pct}%` }} />
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 text-xs">
                                <div>
                                    <p className="text-slate-500">Target</p>
                                    <p className="font-semibold tabular-nums text-slate-900">{formatMwk(c.target_amount)}</p>
                                </div>
                                <div>
                                    <p className="text-slate-500">Total Pledged</p>
                                    <p className="font-semibold tabular-nums text-slate-900">{formatMwk(c.total_pledged)}</p>
                                </div>
                                <div>
                                    <p className="text-slate-500">Collected</p>
                                    <p className="font-semibold tabular-nums text-blue-700">{formatMwk(c.total_collected)}</p>
                                </div>
                                <div>
                                    <p className="text-slate-500">Fund Balance</p>
                                    <p className="font-bold tabular-nums text-slate-900">{formatMwk(c.fund_balance)}</p>
                                </div>
                            </div>

                            <div className="flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                                <span>Due: {c.due_on ? formatDate(c.due_on) : 'Ongoing'}</span>
                                <Link
                                    href={`/pledges/${c.id}`}
                                    className="inline-flex items-center gap-1 font-semibold text-blue-600 hover:text-blue-700"
                                >
                                    Manage &amp; Pay <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>

            {filtered.length === 0 && (
                <Card>
                    <CardContent className="py-12 text-center text-sm text-slate-500">
                        No pledge campaigns match your filter.
                    </CardContent>
                </Card>
            )}

            <Modal open={open} onClose={() => setOpen(false)} title="Create Pledge Campaign" description="Automatically opens a restricted fund in the ledger">
                <form onSubmit={submit} className="space-y-4">
                    <Field label="Campaign Name" required error={errors.name}>
                        <TextInput value={data.name} onChange={(e) => setData('name', e.target.value)} placeholder="e.g. New Church Roof" required />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Category" error={errors.category}>
                            <SelectInput value={data.category} onChange={(e) => setData('category', e.target.value)}>
                                <option value="Building">Building</option>
                                <option value="Equipment">Equipment</option>
                                <option value="Ministry">Ministry</option>
                                <option value="Event">Event</option>
                                <option value="Other">Other</option>
                            </SelectInput>
                        </Field>
                        <Field label="Target Amount (MWK)" required error={errors.target_amount}>
                            <TextInput type="number" step="0.01" min="0.01" value={data.target_amount} onChange={(e) => setData('target_amount', e.target.value)} required />
                        </Field>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Opened Date" required error={errors.opened_on}>
                            <TextInput type="date" value={data.opened_on} onChange={(e) => setData('opened_on', e.target.value)} required />
                        </Field>
                        <Field label="Due Date (Optional)" error={errors.due_on}>
                            <TextInput type="date" value={data.due_on} onChange={(e) => setData('due_on', e.target.value)} />
                        </Field>
                    </div>
                    <Field label="Description" error={errors.description}>
                        <TextareaInput value={data.description} onChange={(e) => setData('description', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={processing}>{processing ? 'Creating...' : 'Create Campaign'}</Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
