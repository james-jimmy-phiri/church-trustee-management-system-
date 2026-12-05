import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowRight, Layers, PiggyBank, Plus, Wallet } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent } from '../../Components/ui/Card';
import { Field, SelectInput, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { can, formatMwk } from '../../lib/format';

export default function FundsIndex({ funds = [], fundTypes = [], stats = {} }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [open, setOpen] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        type: fundTypes[0]?.value || 'other',
        is_restricted: true,
        description: '',
    });

    function submit(e) {
        e.preventDefault();
        post('/funds', {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    }

    return (
        <AppLayout
            title="Total Funds"
            subtitle="Every church fund with its live append-only ledger balance"
            actions={
                can(user, 'funds.manage') && (
                    <Button size="sm" onClick={() => setOpen(true)}>
                        <Plus className="h-4 w-4" />
                        New Fund
                    </Button>
                )
            }
        >
            <Head title="Total Funds" />

            {/* Total Funds Summary */}
            <div className="relative mb-6 overflow-hidden rounded-2xl bg-gradient-to-br from-blue-700 via-blue-800 to-blue-950 p-6 text-white shadow-lg sm:p-8">
                <div className="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/10 blur-2xl" />
                <div className="pointer-events-none absolute -bottom-20 right-24 h-48 w-48 rounded-full bg-blue-400/20 blur-2xl" />
                <div className="relative flex flex-wrap items-center justify-between gap-6">
                    <div className="flex items-center gap-5">
                        <div className="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white/15 backdrop-blur">
                            <PiggyBank className="h-8 w-8 text-blue-100" />
                        </div>
                        <div>
                            <p className="text-sm font-medium uppercase tracking-wider text-blue-200">Total Funds Held</p>
                            <p className="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">
                                {formatMwk(stats.total_balance ?? 0)}
                            </p>
                            <p className="mt-1 text-xs text-blue-200/80">Combined live balance across all church funds</p>
                        </div>
                    </div>
                    <div className="flex items-center gap-6">
                        <div className="text-center">
                            <p className="flex items-center justify-center gap-1.5 text-2xl font-bold">{stats.fund_count ?? funds.length}</p>
                            <p className="mt-0.5 flex items-center gap-1 text-xs text-blue-200">
                                <Layers className="h-3.5 w-3.5" /> Total Funds
                            </p>
                        </div>
                        <div className="h-10 w-px bg-white/20" />
                        <div className="text-center">
                            <p className="text-2xl font-bold">{stats.active_count ?? 0}</p>
                            <p className="mt-0.5 flex items-center gap-1 text-xs text-blue-200">
                                <Wallet className="h-3.5 w-3.5" /> Active
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                {funds.map((f) => (
                    <Card key={f.id} className="transition hover:border-blue-300">
                        <CardContent className="space-y-4">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="slate">{f.type_label}</Badge>
                                        {f.is_restricted && <Badge variant="amber">Restricted</Badge>}
                                    </div>
                                    <h3 className="mt-2 text-lg font-bold text-slate-900">{f.name}</h3>
                                </div>
                                <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                    <Wallet className="h-5 w-5" />
                                </div>
                            </div>

                            {f.description && <p className="text-xs text-slate-500">{f.description}</p>}

                            <div className="flex items-end justify-between border-t border-slate-100 pt-3">
                                <div>
                                    <p className="text-xs text-slate-500">Current Balance</p>
                                    <p className={`text-xl font-bold ${f.balance < 0 ? 'text-rose-600' : 'text-blue-700'}`}>
                                        {formatMwk(f.balance)}
                                    </p>
                                </div>
                                <Link href={`/funds/${f.id}`} className="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700">
                                    View Ledger ({f.txn_count}) <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>

            <Modal open={open} onClose={() => setOpen(false)} title="Create Fund">
                <form onSubmit={submit} className="space-y-4">
                    <Field label="Fund Name" required error={errors.name}>
                        <TextInput value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                    </Field>
                    <Field label="Type" required error={errors.type}>
                        <SelectInput value={data.type} onChange={(e) => setData('type', e.target.value)}>
                            {fundTypes.map((t) => (
                                <option key={t.value} value={t.value}>{t.label}</option>
                            ))}
                        </SelectInput>
                    </Field>
                    <label className="flex items-center gap-2 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.is_restricted}
                            onChange={(e) => setData('is_restricted', e.target.checked)}
                        />
                        Restricted fund (dedicated purpose)
                    </label>
                    <Field label="Description" error={errors.description}>
                        <TextareaInput rows={2} value={data.description} onChange={(e) => setData('description', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={processing}>Create Fund</Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
