import { Head, useForm, usePage } from '@inertiajs/react';
import { Eye, Lock, Plus, TrendingDown, TrendingUp, Undo2 } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent } from '../../Components/ui/Card';
import { Field, SelectInput, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { StatCard } from '../../Components/ui/StatCard';
import { VoidModal } from '../../Components/ui/VoidModal';
import { can, formatDate, formatMwk } from '../../lib/format';

export default function TithesIndex({ summary = {}, tithes = [], expenses = [], members = [], paymentMethods = [] }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [tab, setTab] = useState('income');
    const [titheOpen, setTitheOpen] = useState(false);
    const [expOpen, setExpOpen] = useState(false);
    const [voidTarget, setVoidTarget] = useState(null);

    const today = new Date().toISOString().slice(0, 10);
    const titheForm = useForm({
        received_on: today,
        amount: '',
        member_id: '',
        payment_method_id: paymentMethods[0]?.id || '',
        reference: '',
        notes: '',
    });

    const expForm = useForm({
        expense_date: today,
        amount: '',
        supplier: '',
        description: '',
        voucher: null,
    });

    const titheBalance = Number(summary.balance || 0);
    const expAmount = Number(expForm.data.amount || 0);
    const expWarning = expAmount > 0 && expAmount > titheBalance
        ? `Exceeds the private tithe balance (${formatMwk(titheBalance)}) — the fund will go over-drawn.`
        : null;

    return (
        <AppLayout
            title="Pastor Private Tithing Console"
            subtitle="Confidential tithing income & expenses — strictly inaccessible to all other roles"
            actions={
                can(user, 'tithes.manage') && (
                    <div className="flex gap-2">
                        <Button size="sm" onClick={() => setTitheOpen(true)}>
                            <Plus className="h-4 w-4" />
                            Record Tithe
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => setExpOpen(true)}>
                            <Plus className="h-4 w-4" />
                            Tithe Expense
                        </Button>
                    </div>
                )
            }
        >
            <Head title="Tithing Console" />

            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard title="Private Tithe Balance" value={formatMwk(summary.balance)} icon={Lock} tone="purple" />
                <StatCard title="Total Tithe Income" value={formatMwk(summary.total_income)} icon={TrendingUp} tone="blue" />
                <StatCard title="Total Tithe Expenses" value={formatMwk(summary.total_expenses)} icon={TrendingDown} tone="rose" />
            </div>

            <div className="mt-6">
                <div className="mb-4 flex gap-2 border-b border-slate-200 pb-3">
                    <button
                        type="button"
                        onClick={() => setTab('income')}
                        className={`rounded-lg px-4 py-2 text-sm font-medium cursor-pointer ${
                            tab === 'income' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'
                        }`}
                    >
                        Tithe Income ({tithes.length})
                    </button>
                    <button
                        type="button"
                        onClick={() => setTab('expenses')}
                        className={`rounded-lg px-4 py-2 text-sm font-medium cursor-pointer ${
                            tab === 'expenses' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'
                        }`}
                    >
                        Tithe Expenses ({expenses.length})
                    </button>
                </div>

                {tab === 'income' ? (
                    <Card>
                        <CardContent className="p-0">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-5 py-3">Date</th>
                                            <th className="px-5 py-3">Member</th>
                                            <th className="px-5 py-3">Method / Reference</th>
                                            <th className="px-5 py-3 text-right">Amount</th>
                                            <th className="px-5 py-3 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {tithes.map((t) => (
                                            <tr key={t.id} className={t.is_voided ? 'bg-rose-50/40 text-slate-400' : 'hover:bg-slate-50/60'}>
                                                <td className="px-5 py-3">{formatDate(t.received_on)}</td>
                                                <td className="px-5 py-3 font-medium text-slate-900">{t.member_name}</td>
                                                <td className="px-5 py-3 text-xs text-slate-600">
                                                    {t.payment_method}{t.reference ? ` · ${t.reference}` : ''}
                                                </td>
                                                <td className="px-5 py-3 text-right font-bold text-blue-700">{formatMwk(t.amount)}</td>
                                                <td className="px-5 py-3 text-right">
                                                    {t.is_voided ? (
                                                        <Badge variant="rose">Voided</Badge>
                                                    ) : (
                                                        can(user, 'tithes.manage') && (
                                                            <Button size="xs" variant="outline" onClick={() => setVoidTarget({ url: `/tithes/${t.id}/void`, title: 'Void Tithe' })}>
                                                                <Undo2 className="h-3.5 w-3.5" />
                                                                Void
                                                            </Button>
                                                        )
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                        {tithes.length === 0 && (
                                            <tr><td colSpan={5} className="px-5 py-10 text-center text-slate-500">No tithes recorded yet.</td></tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardContent className="p-0">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-5 py-3">Date</th>
                                            <th className="px-5 py-3">Description</th>
                                            <th className="px-5 py-3">Supplier</th>
                                            <th className="px-5 py-3 text-right">Amount</th>
                                            <th className="px-5 py-3 text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {expenses.map((e) => (
                                            <tr key={e.id} className={e.is_voided ? 'bg-rose-50/40 text-slate-400' : 'hover:bg-slate-50/60'}>
                                                <td className="px-5 py-3">{formatDate(e.expense_date)}</td>
                                                <td className="px-5 py-3 font-medium text-slate-900">{e.description}</td>
                                                <td className="px-5 py-3 text-xs text-slate-600">{e.supplier || '—'}</td>
                                                <td className="px-5 py-3 text-right font-bold text-rose-600">{formatMwk(e.amount)}</td>
                                                <td className="px-5 py-3 text-right">
                                                    <div className="flex justify-end gap-2">
                                                        {e.voucher_url && (
                                                            <a href={e.voucher_url} target="_blank" rel="noreferrer">
                                                                <Button size="xs" variant="ghost"><Eye className="h-3.5 w-3.5" /></Button>
                                                            </a>
                                                        )}
                                                        {e.is_voided ? (
                                                            <Badge variant="rose">Voided</Badge>
                                                        ) : (
                                                            can(user, 'tithes.manage') && (
                                                                <Button size="xs" variant="outline" onClick={() => setVoidTarget({ url: `/tithe-expenses/${e.id}/void`, title: 'Void Tithe Expense' })}>
                                                                    <Undo2 className="h-3.5 w-3.5" />
                                                                    Void
                                                                </Button>
                                                            )
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                        {expenses.length === 0 && (
                                            <tr><td colSpan={5} className="px-5 py-10 text-center text-slate-500">No tithe expenses recorded yet.</td></tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>
                )}
            </div>

            <Modal open={titheOpen} onClose={() => setTitheOpen(false)} title="Record Private Tithe">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        titheForm.post('/tithes', {
                            onSuccess: () => { titheForm.reset(); setTitheOpen(false); },
                        });
                    }}
                    className="space-y-4"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Date Received" required error={titheForm.errors.received_on}>
                            <TextInput type="date" max={today} value={titheForm.data.received_on} onChange={(e) => titheForm.setData('received_on', e.target.value)} required />
                        </Field>
                        <Field label="Amount (MWK)" required error={titheForm.errors.amount}>
                            <TextInput type="number" step="0.01" min="0.01" value={titheForm.data.amount} onChange={(e) => titheForm.setData('amount', e.target.value)} required />
                        </Field>
                    </div>
                    <Field label="Member (Optional)">
                        <SelectInput value={titheForm.data.member_id} onChange={(e) => titheForm.setData('member_id', e.target.value)}>
                            <option value="">Confidential / Anonymous</option>
                            {members.map((m) => <option key={m.id} value={m.id}>{m.name}</option>)}
                        </SelectInput>
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Payment Method">
                            <SelectInput value={titheForm.data.payment_method_id} onChange={(e) => titheForm.setData('payment_method_id', e.target.value)}>
                                {paymentMethods.map((pm) => <option key={pm.id} value={pm.id}>{pm.name}</option>)}
                            </SelectInput>
                        </Field>
                        <Field label="Reference">
                            <TextInput value={titheForm.data.reference} onChange={(e) => titheForm.setData('reference', e.target.value)} />
                        </Field>
                    </div>
                    <Field label="Notes">
                        <TextareaInput rows={2} value={titheForm.data.notes} onChange={(e) => titheForm.setData('notes', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setTitheOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={titheForm.processing}>Save Tithe</Button>
                    </div>
                </form>
            </Modal>

            <Modal open={expOpen} onClose={() => setExpOpen(false)} title="Record Tithe Expense">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        expForm.post('/tithe-expenses', {
                            forceFormData: true,
                            onSuccess: () => { expForm.reset(); setExpOpen(false); },
                        });
                    }}
                    className="space-y-4"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Date" required error={expForm.errors.expense_date}>
                            <TextInput type="date" max={today} value={expForm.data.expense_date} onChange={(e) => expForm.setData('expense_date', e.target.value)} required />
                        </Field>
                        <Field label="Amount (MWK)" required error={expForm.errors.amount} warning={expWarning}>
                            <TextInput type="number" step="0.01" min="0.01" value={expForm.data.amount} onChange={(e) => expForm.setData('amount', e.target.value)} required />
                        </Field>
                    </div>
                    <Field label="Supplier / Payee">
                        <TextInput value={expForm.data.supplier} onChange={(e) => expForm.setData('supplier', e.target.value)} />
                    </Field>
                    <Field label="Description" required error={expForm.errors.description}>
                        <TextareaInput rows={2} value={expForm.data.description} onChange={(e) => expForm.setData('description', e.target.value)} required />
                    </Field>
                    <Field label="Voucher (Optional)">
                        <input
                            type="file"
                            accept="image/*,.pdf"
                            onChange={(e) => expForm.setData('voucher', e.target.files[0] || null)}
                            className="block w-full text-xs text-slate-600"
                        />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setExpOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={expForm.processing}>Save Tithe Expense</Button>
                    </div>
                </form>
            </Modal>

            <VoidModal
                open={Boolean(voidTarget)}
                onClose={() => setVoidTarget(null)}
                postUrl={voidTarget?.url || ''}
                title={voidTarget?.title || 'Void Record'}
            />
        </AppLayout>
    );
}
