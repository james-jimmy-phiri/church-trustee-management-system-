import { Head, router, useForm, usePage } from '@inertiajs/react';
import { ArrowRight, Check, Plus } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, SelectInput, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { can, formatDate, formatMwk } from '../../lib/format';

export default function FundTransfers({ transfers = [], funds = [] }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [open, setOpen] = useState(false);

    const today = new Date().toISOString().slice(0, 10);
    const { data, setData, post, processing, errors, reset } = useForm({
        from_fund_id: funds[0]?.id || '',
        to_fund_id: funds[1]?.id || '',
        amount: '',
        transferred_on: today,
        reason: '',
    });

    const fromFund = funds.find((f) => String(f.id) === String(data.from_fund_id));
    const transferAmount = Number(data.amount || 0);
    const exceedsBalance = fromFund && transferAmount > Number(fromFund.balance || 0);

    function submit(e) {
        e.preventDefault();
        post('/transfers', {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    }

    return (
        <AppLayout
            title="Inter-Fund Transfers"
            subtitle="Paired ledger transfers between funds — posted immediately"
            actions={
                can(user, 'expenses.create') && (
                    <Button size="sm" onClick={() => setOpen(true)}>
                        <Plus className="h-4 w-4" />
                        Request Transfer
                    </Button>
                )
            }
        >
            <Head title="Fund Transfers" />

            <Card>
                <CardHeader>
                    <CardTitle>Transfer Requests</CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Date</th>
                                    <th className="px-5 py-3">From → To</th>
                                    <th className="px-5 py-3">Reason</th>
                                    <th className="px-5 py-3 text-right">Amount</th>
                                    <th className="px-5 py-3">Status</th>
                                    <th className="px-5 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {transfers.map((t) => (
                                    <tr key={t.id} className="hover:bg-slate-50/60">
                                        <td className="whitespace-nowrap px-5 py-3">{formatDate(t.transferred_on)}</td>
                                        <td className="px-5 py-3 font-medium text-slate-900">
                                            <span className="inline-flex items-center gap-1.5">
                                                {t.from_fund} <ArrowRight className="h-3.5 w-3.5 text-slate-400" /> {t.to_fund}
                                            </span>
                                        </td>
                                        <td className="px-5 py-3 text-xs text-slate-600">{t.reason}</td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right font-bold">{formatMwk(t.amount)}</td>
                                        <td className="px-5 py-3">
                                            <Badge variant={t.status === 'approved' ? 'blue' : 'amber'}>{t.status}</Badge>
                                        </td>
                                        <td className="px-5 py-3 text-right">
                                            {t.status === 'pending' && can(user, 'expenses.approve') && (
                                                <Button
                                                    size="xs"
                                                    onClick={() => router.post(`/transfers/${t.id}/approve`, {}, { preserveScroll: true })}
                                                >
                                                    <Check className="h-3.5 w-3.5" />
                                                    Approve &amp; Post
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {transfers.length === 0 && (
                                    <tr>
                                        <td colSpan={6} className="px-5 py-10 text-center text-slate-500">
                                            No fund transfers requested yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Modal open={open} onClose={() => setOpen(false)} title="Request Fund Transfer">
                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="From Fund" required error={errors.from_fund_id}>
                            <SelectInput value={data.from_fund_id} onChange={(e) => setData('from_fund_id', e.target.value)} required>
                                {funds.map((f) => (
                                    <option key={f.id} value={f.id}>{f.name} ({formatMwk(f.balance)})</option>
                                ))}
                            </SelectInput>
                        </Field>
                        <Field label="To Fund" required error={errors.to_fund_id}>
                            <SelectInput value={data.to_fund_id} onChange={(e) => setData('to_fund_id', e.target.value)} required>
                                {funds.map((f) => (
                                    <option key={f.id} value={f.id}>{f.name}</option>
                                ))}
                            </SelectInput>
                        </Field>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Amount (MWK)"
                            required
                            error={errors.amount}
                            warning={exceedsBalance ? `Exceeds ${fromFund.name} balance (${formatMwk(fromFund.balance)}) — will post as an over-balance transfer.` : null}
                        >
                            <TextInput type="number" step="0.01" min="0.01" value={data.amount} onChange={(e) => setData('amount', e.target.value)} required />
                        </Field>
                        <Field label="Date" required error={errors.transferred_on}>
                            <TextInput type="date" max={today} value={data.transferred_on} onChange={(e) => setData('transferred_on', e.target.value)} required />
                        </Field>
                    </div>
                    <Field label="Reason" required error={errors.reason}>
                        <TextareaInput rows={2} value={data.reason} onChange={(e) => setData('reason', e.target.value)} required />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={processing}>Submit Request</Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
