import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    Banknote,
    CheckCircle2,
    FileDown,
    FileText,
    MessageCircle,
    Pencil,
    Plus,
    Search,
    Undo2,
    UserPlus,
} from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, SelectInput, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { StatCard } from '../../Components/ui/StatCard';
import { VoidModal } from '../../Components/ui/VoidModal';
import { can, formatDate, formatMwk } from '../../lib/format';

export default function PledgeShow({
    campaign,
    commitments = [],
    payments = [],
    expenses = [],
    isDeaconOnly = false,
    members = [],
    paymentMethods = [],
    expenseCategories = [],
}) {
    const { auth, church, flash } = usePage().props;
    const user = auth?.user;
    const [tab, setTab] = useState('commitments');
    const [memberSearch, setMemberSearch] = useState('');
    const [balanceFilter, setBalanceFilter] = useState('all');
    const [commitOpen, setCommitOpen] = useState(false);
    const [editCampaignOpen, setEditCampaignOpen] = useState(false);
    const [memberOpen, setMemberOpen] = useState(false);
    const [payTarget, setPayTarget] = useState(null);
    const [voidTarget, setVoidTarget] = useState(null);
    const [expenseOpen, setExpenseOpen] = useState(false);
    const [paymentSearch, setPaymentSearch] = useState('');
    const [expenseSearch, setExpenseSearch] = useState('');

    const commitForm = useForm({ member_id: '', pledged_amount: '', notes: '' });
    const memberForm = useForm({ name: '', phone: '', email: '' });
    const editForm = useForm({
        name: campaign.name,
        category: campaign.category,
        due_on: campaign.due_on || '',
        target_amount: campaign.target_amount,
        status: campaign.status,
        description: campaign.description || '',
    });
    const payForm = useForm({
        paid_on: new Date().toISOString().slice(0, 10),
        amount: '',
        payment_method_id: paymentMethods[0]?.id || '',
        reference: '',
    });
    const expenseForm = useForm({
        expense_date: new Date().toISOString().slice(0, 10),
        fund_id: campaign.fund_id || '',
        expense_category_id: '',
        supplier: '',
        quantity: '',
        unit_cost: '',
        amount: '',
        source_specification: '',
        description: '',
        voucher: null,
    });

    const pct = campaign.target_amount > 0
        ? Math.min(100, Math.round((campaign.total_collected / campaign.target_amount) * 1000) / 10)
        : 0;

    /* Inline accounting warnings */
    const payAmount = Number(payForm.data.amount || 0);
    const payWarning = payTarget && payAmount > 0 && payAmount > Number(payTarget.outstanding || 0)
        ? `Exceeds ${payTarget.member_name}'s outstanding balance (${formatMwk(payTarget.outstanding)}) by ${formatMwk(payAmount - Number(payTarget.outstanding))}.`
        : null;

    const expenseAmount = Number(expenseForm.data.amount || 0);
    const fundBalance = Number(campaign.fund_balance || 0);
    const expenseWarning = expenseAmount > 0 && expenseAmount > fundBalance
        ? `Exceeds the campaign fund balance (${formatMwk(fundBalance)}) — will post as an over-balance entry.`
        : null;

    const pledgedAmount = Number(commitForm.data.pledged_amount || 0);
    const campaignTarget = Number(campaign.target_amount || 0);
    const campaignPledged = Number(campaign.total_pledged || 0);
    const commitWarning = campaignTarget > 0 && pledgedAmount > 0 && campaignPledged + pledgedAmount > campaignTarget
        ? `Total pledged would reach ${formatMwk(campaignPledged + pledgedAmount)} — above the ${formatMwk(campaignTarget)} target.`
        : null;

    const editTargetAmount = Number(editForm.data.target_amount || 0);
    const campaignCollected = Number(campaign.total_collected || 0);
    const targetWarning = editTargetAmount > 0 && editTargetAmount < campaignCollected
        ? `Below the ${formatMwk(campaignCollected)} already collected — progress will exceed 100%.`
        : null;

    function buildWhatsAppUrl(p) {
        const msg = `Dear ${p.member_name},\nThank you for your pledge payment of ${formatMwk(p.amount)} towards "${campaign.name}" on ${formatDate(p.paid_on)}.\nReceipt: ${p.receipt_number}\nMethod: ${p.payment_method}\n\n${church?.name || 'Eagles Nest'} Trustees. God bless you!`;
        let phone = String(p.member_phone || '').replace(/[^0-9]/g, '');
        if (phone.startsWith('0') && phone.length === 10) {
            phone = '265' + phone.slice(1);
        }
        return phone
            ? `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`
            : `https://api.whatsapp.com/send?text=${encodeURIComponent(msg)}`;
    }

    const selectedMethod = paymentMethods.find((m) => String(m.id) === String(payForm.data.payment_method_id));
    const lastPayment = flash?.last_payment;

    const filteredCommitments = commitments.filter((m) => {
        if (balanceFilter === 'outstanding' && m.outstanding <= 0) return false;
        if (balanceFilter === 'paid' && m.outstanding > 0) return false;
        if (memberSearch && !String(m.member_name || '').toLowerCase().includes(memberSearch.toLowerCase())) {
            return false;
        }
        return true;
    });

    const filteredPayments = payments.filter((p) => {
        if (!paymentSearch) return true;
        const q = paymentSearch.toLowerCase();
        return [p.member_name, p.receipt_number, p.payment_method, p.reference]
            .some((v) => String(v || '').toLowerCase().includes(q));
    });

    const filteredExpenses = expenses.filter((e) => {
        if (!expenseSearch) return true;
        const q = expenseSearch.toLowerCase();
        return [e.description, e.status, e.expense_date]
            .some((v) => String(v || '').toLowerCase().includes(q));
    });

    return (
        <AppLayout
            title={campaign.name}
            subtitle={`${campaign.category} · ${campaign.status_label} · Due ${campaign.due_on ? formatDate(campaign.due_on) : 'Ongoing'}`}
            actions={
                <div className="flex flex-wrap items-center gap-2">
                    <Link href="/pledges">
                        <Button variant="outline" size="sm">
                            <ArrowLeft className="h-4 w-4" />
                            Back
                        </Button>
                    </Link>
                    {can(user, 'pledges.create') && !campaign.is_voided && (
                        <>
                            <Button variant="outline" size="sm" onClick={() => setEditCampaignOpen(true)}>
                                <Pencil className="h-4 w-4" />
                                Edit
                            </Button>
                            <Button size="sm" onClick={() => setCommitOpen(true)}>
                                <Plus className="h-4 w-4" />
                                Add Commitment
                            </Button>
                        </>
                    )}
                </div>
            }
        >
            <Head title={campaign.name} />

            {/* Instant Receipt Actions after recording payment */}
            {lastPayment && (
                <div className="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                    <div className="flex items-center gap-2.5">
                        <CheckCircle2 className="h-5 w-5 text-blue-600" />
                        <span>
                            Receipt <strong className="font-mono">{lastPayment.receipt_number}</strong> issued for{' '}
                            <strong>{lastPayment.member_name}</strong> ({formatMwk(lastPayment.amount)})
                        </span>
                    </div>
                    <div className="flex gap-2">
                        <a href={`/pledge-payments/${lastPayment.id}/receipt`} target="_blank" rel="noreferrer">
                            <Button size="xs" variant="outline">
                                <FileDown className="h-3.5 w-3.5" />
                                Download Receipt PDF
                            </Button>
                        </a>
                        <a href={buildWhatsAppUrl(lastPayment)} target="_blank" rel="noreferrer">
                            <Button size="xs">
                                <MessageCircle className="h-3.5 w-3.5" />
                                Send via WhatsApp
                            </Button>
                        </a>
                    </div>
                </div>
            )}

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard title="Campaign Target" value={formatMwk(campaign.target_amount)} subtitle={`${pct}% achieved`} tone="slate" />
                <StatCard title="Total Pledged" value={formatMwk(campaign.total_pledged)} subtitle="Committed by members" tone="blue" />
                <StatCard title="Total Collected" value={formatMwk(campaign.total_collected)} subtitle={`Spent: ${formatMwk(campaign.total_spent)}`} tone="blue" />
                <StatCard title="Available Balance" value={formatMwk(campaign.fund_balance)} subtitle="Live campaign fund" tone="blue" />
            </div>

            {isDeaconOnly ? (
                <Card className="mt-6">
                    <CardContent className="py-10 text-center text-sm text-slate-600">
                        Individual donor commitments and receipt details are hidden for the Deacon summary view.
                    </CardContent>
                </Card>
            ) : (
                <div className="mt-6">
                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                        <div className="flex flex-wrap gap-2">
                            {[
                                { id: 'commitments', label: `Member Commitments (${commitments.length})` },
                                { id: 'payments', label: `Payments & Receipts (${payments.length})` },
                                { id: 'expenses', label: `Campaign Expenses (${expenses.length})` },
                            ].map((t) => (
                                <button
                                    key={t.id}
                                    type="button"
                                    onClick={() => setTab(t.id)}
                                    className={`rounded-lg px-4 py-2 text-sm font-medium transition cursor-pointer ${
                                        tab === t.id ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-100'
                                    }`}
                                >
                                    {t.label}
                                </button>
                            ))}
                        </div>
                    </div>

                    {tab === 'commitments' && (
                        <Card>
                            <CardHeader>
                                <div className="inline-flex rounded-lg border border-slate-200 bg-slate-100/80 p-0.5">
                                    {[
                                        { value: 'all', label: 'All' },
                                        { value: 'outstanding', label: 'Outstanding' },
                                        { value: 'paid', label: 'Completed' },
                                    ].map((opt) => (
                                        <button
                                            key={opt.value}
                                            type="button"
                                            onClick={() => setBalanceFilter(opt.value)}
                                            className={`rounded-md px-3 py-1 text-xs font-medium transition cursor-pointer ${
                                                balanceFilter === opt.value ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600'
                                            }`}
                                        >
                                            {opt.label}
                                        </button>
                                    ))}
                                </div>
                                <div className="relative w-full sm:w-60">
                                    <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                                    <TextInput
                                        value={memberSearch}
                                        onChange={(e) => setMemberSearch(e.target.value)}
                                        placeholder="Search member..."
                                        className="pl-9"
                                    />
                                </div>
                            </CardHeader>
                            <CardContent className="p-0">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead className="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th className="px-5 py-3">Member</th>
                                                <th className="px-5 py-3 text-right">Pledged</th>
                                                <th className="px-5 py-3 text-right">Paid</th>
                                                <th className="px-5 py-3 text-right">Outstanding</th>
                                                <th className="px-5 py-3 text-right">Progress</th>
                                                <th className="px-5 py-3 text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {filteredCommitments.map((m) => (
                                                <tr key={m.id} className={m.is_voided ? 'bg-rose-50/40 text-slate-400' : 'hover:bg-slate-50/60'}>
                                                    <td className="px-5 py-3">
                                                        <p className="font-semibold text-slate-900">{m.member_name}</p>
                                                        {m.member_phone && <p className="text-xs text-slate-500">{m.member_phone}</p>}
                                                    </td>
                                                    <td className="whitespace-nowrap px-5 py-3 text-right font-medium tabular-nums">{formatMwk(m.pledged_amount)}</td>
                                                    <td className="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-blue-700">{formatMwk(m.total_paid)}</td>
                                                    <td className="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-rose-600">{formatMwk(m.outstanding)}</td>
                                                    <td className="px-5 py-3 text-right">
                                                        <Badge variant={m.pct >= 100 ? 'blue' : 'amber'}>{m.pct}%</Badge>
                                                    </td>
                                                    <td className="whitespace-nowrap px-5 py-3 text-right">
                                                        <div className="flex justify-end gap-2">
                                                            <a href={`/commitments/${m.id}/statement`} target="_blank" rel="noreferrer">
                                                                <Button size="xs" variant="outline">
                                                                    <FileText className="h-3.5 w-3.5" />
                                                                    Statement
                                                                </Button>
                                                            </a>
                                                            {!m.is_voided && can(user, 'pledges.create') && (
                                                                <Button
                                                                    size="xs"
                                                                    onClick={() => {
                                                                        payForm.setData('amount', m.outstanding > 0 ? String(m.outstanding) : '');
                                                                        setPayTarget(m);
                                                                    }}
                                                                >
                                                                    <Banknote className="h-3.5 w-3.5" />
                                                                    Record Payment
                                                                </Button>
                                                            )}
                                                            {!m.is_voided && can(user, 'pledges.void') && (
                                                                <Button
                                                                    size="xs"
                                                                    variant="outline"
                                                                    onClick={() => setVoidTarget({ url: `/commitments/${m.id}/void`, label: `${m.member_name}'s commitment` })}
                                                                >
                                                                    Void
                                                                </Button>
                                                            )}
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                            {filteredCommitments.length === 0 && (
                                                <tr>
                                                    <td colSpan={6} className="px-5 py-10 text-center text-slate-500">
                                                        No commitments match your filter.
                                                    </td>
                                                </tr>
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {tab === 'payments' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Payments &amp; Receipts</CardTitle>
                                <div className="relative w-full sm:w-64">
                                    <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                                    <TextInput
                                        value={paymentSearch}
                                        onChange={(e) => setPaymentSearch(e.target.value)}
                                        placeholder="Search member, receipt, method..."
                                        className="pl-9"
                                    />
                                </div>
                            </CardHeader>
                            <CardContent className="p-0">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead className="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th className="px-5 py-3">Date</th>
                                                <th className="px-5 py-3">Receipt #</th>
                                                <th className="px-5 py-3">Member</th>
                                                <th className="px-5 py-3">Method / Ref</th>
                                                <th className="px-5 py-3 text-right">Amount</th>
                                                <th className="px-5 py-3 text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {filteredPayments.map((p) => (
                                                <tr key={p.id} className={p.is_voided ? 'bg-rose-50/40 text-slate-400' : 'hover:bg-slate-50/60'}>
                                                    <td className="whitespace-nowrap px-5 py-3">{formatDate(p.paid_on)}</td>
                                                    <td className="whitespace-nowrap px-5 py-3 font-mono text-xs font-semibold text-slate-800">
                                                        {p.receipt_number}
                                                        {p.is_voided && <Badge variant="rose" className="ml-2">VOID</Badge>}
                                                    </td>
                                                    <td className="px-5 py-3 font-medium text-slate-900">{p.member_name}</td>
                                                    <td className="px-5 py-3 text-xs text-slate-600">
                                                        {p.payment_method}{p.reference ? ` · ${p.reference}` : ''}
                                                    </td>
                                                    <td className="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums text-blue-700">{formatMwk(p.amount)}</td>
                                                    <td className="whitespace-nowrap px-5 py-3 text-right">
                                                        <div className="flex justify-end gap-2">
                                                            <a href={`/pledge-payments/${p.id}/receipt`} target="_blank" rel="noreferrer">
                                                                <Button size="xs" variant="outline">
                                                                    <FileDown className="h-3.5 w-3.5" />
                                                                    Receipt PDF
                                                                </Button>
                                                            </a>
                                                            {!p.is_voided && (
                                                                <a href={buildWhatsAppUrl(p)} target="_blank" rel="noreferrer">
                                                                    <Button size="xs" variant="primary">
                                                                        <MessageCircle className="h-3.5 w-3.5" />
                                                                        WhatsApp
                                                                    </Button>
                                                                </a>
                                                            )}
                                                            {!p.is_voided && can(user, 'pledges.void') && (
                                                                <Button
                                                                    size="xs"
                                                                    variant="outline"
                                                                    onClick={() => setVoidTarget({ url: `/pledge-payments/${p.id}/void`, label: `receipt ${p.receipt_number}` })}
                                                                >
                                                                    <Undo2 className="h-3.5 w-3.5" />
                                                                </Button>
                                                            )}
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))}
                                            {filteredPayments.length === 0 && (
                                                <tr>
                                                    <td colSpan={6} className="px-5 py-10 text-center text-slate-500">
                                                        {paymentSearch ? 'No payments match your search.' : 'No payments recorded yet.'}
                                                    </td>
                                                </tr>
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {tab === 'expenses' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Campaign Fund Expenses</CardTitle>
                                <div className="flex flex-wrap items-center gap-2">
                                    <div className="relative w-full sm:w-56">
                                        <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                                        <TextInput
                                            value={expenseSearch}
                                            onChange={(e) => setExpenseSearch(e.target.value)}
                                            placeholder="Search expenses..."
                                            className="pl-9"
                                        />
                                    </div>
                                    {can(user, 'expenses.create') && (
                                        <Button size="xs" variant="outline" onClick={() => setExpenseOpen(true)}>
                                            <Plus className="h-3.5 w-3.5" />
                                            Record Expense
                                        </Button>
                                    )}
                                </div>
                            </CardHeader>
                            <CardContent className="p-0">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead className="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th className="px-5 py-3">Date</th>
                                                <th className="px-5 py-3">Description</th>
                                                <th className="px-5 py-3">Status</th>
                                                <th className="px-5 py-3 text-right">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {filteredExpenses.map((e) => (
                                                <tr key={e.id}>
                                                    <td className="px-5 py-3">{formatDate(e.expense_date)}</td>
                                                    <td className="px-5 py-3">{e.description}</td>
                                                    <td className="px-5 py-3"><Badge variant="slate">{e.status}</Badge></td>
                                                    <td className="px-5 py-3 text-right font-semibold tabular-nums text-rose-600">{formatMwk(e.amount)}</td>
                                                </tr>
                                            ))}
                                            {filteredExpenses.length === 0 && (
                                                <tr>
                                                    <td colSpan={4} className="px-5 py-10 text-center text-slate-500">
                                                        {expenseSearch ? 'No expenses match your search.' : 'No expenses charged to this campaign yet.'}
                                                    </td>
                                                </tr>
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </CardContent>
                        </Card>
                    )}
                </div>
            )}

            {/* Edit Campaign Modal */}
            <Modal open={editCampaignOpen} onClose={() => setEditCampaignOpen(false)} title="Edit Campaign">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        editForm.put(`/pledges/${campaign.id}`, { onSuccess: () => setEditCampaignOpen(false) });
                    }}
                    className="space-y-4"
                >
                    <Field label="Campaign Name" required error={editForm.errors.name}>
                        <TextInput value={editForm.data.name} onChange={(e) => editForm.setData('name', e.target.value)} required />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Target Amount (MWK)" required error={editForm.errors.target_amount} warning={targetWarning}>
                            <TextInput type="number" step="0.01" min="0.01" value={editForm.data.target_amount} onChange={(e) => editForm.setData('target_amount', e.target.value)} required />
                        </Field>
                        <Field label="Status" required error={editForm.errors.status}>
                            <SelectInput value={editForm.data.status} onChange={(e) => editForm.setData('status', e.target.value)}>
                                <option value="open">Open</option>
                                <option value="closed">Closed</option>
                                <option value="completed">Completed</option>
                            </SelectInput>
                        </Field>
                    </div>
                    <Field label="Due Date" error={editForm.errors.due_on}>
                        <TextInput type="date" value={editForm.data.due_on} onChange={(e) => editForm.setData('due_on', e.target.value)} />
                    </Field>
                    <Field label="Description" error={editForm.errors.description}>
                        <TextareaInput rows={2} value={editForm.data.description} onChange={(e) => editForm.setData('description', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setEditCampaignOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={editForm.processing}>Save Changes</Button>
                    </div>
                </form>
            </Modal>

            {/* Add Commitment Modal */}
            <Modal open={commitOpen} onClose={() => setCommitOpen(false)} title="Add Member Commitment">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        commitForm.post(`/pledges/${campaign.id}/commitments`, {
                            onSuccess: () => {
                                commitForm.reset();
                                setCommitOpen(false);
                            },
                        });
                    }}
                    className="space-y-4"
                >
                    <Field label="Member" required error={commitForm.errors.member_id}>
                        <div className="flex gap-2">
                            <SelectInput
                                value={commitForm.data.member_id}
                                onChange={(e) => commitForm.setData('member_id', e.target.value)}
                                required
                            >
                                <option value="">Select member...</option>
                                {members.map((m) => (
                                    <option key={m.id} value={m.id}>{m.name}{m.phone ? ` (${m.phone})` : ''}</option>
                                ))}
                            </SelectInput>
                            <Button type="button" variant="outline" onClick={() => setMemberOpen(true)} title="New Member">
                                <UserPlus className="h-4 w-4" />
                            </Button>
                        </div>
                    </Field>
                    <Field label="Amount Pledged (MWK)" required error={commitForm.errors.pledged_amount} warning={commitWarning}>
                        <TextInput
                            type="number"
                            step="0.01"
                            min="0.01"
                            value={commitForm.data.pledged_amount}
                            onChange={(e) => commitForm.setData('pledged_amount', e.target.value)}
                            required
                        />
                    </Field>
                    <Field label="Notes" error={commitForm.errors.notes}>
                        <TextareaInput rows={2} value={commitForm.data.notes} onChange={(e) => commitForm.setData('notes', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setCommitOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={commitForm.processing}>Save Commitment</Button>
                    </div>
                </form>
            </Modal>

            {/* Quick Member Modal */}
            <Modal open={memberOpen} onClose={() => setMemberOpen(false)} title="Quick Add Member">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        memberForm.post('/members', {
                            preserveScroll: true,
                            onSuccess: () => {
                                memberForm.reset();
                                setMemberOpen(false);
                            },
                        });
                    }}
                    className="space-y-4"
                >
                    <Field label="Full Name" required error={memberForm.errors.name}>
                        <TextInput value={memberForm.data.name} onChange={(e) => memberForm.setData('name', e.target.value)} required />
                    </Field>
                    <Field label="Phone (for WhatsApp receipts)" error={memberForm.errors.phone}>
                        <TextInput value={memberForm.data.phone} onChange={(e) => memberForm.setData('phone', e.target.value)} placeholder="099..." />
                    </Field>
                    <Field label="Email" error={memberForm.errors.email}>
                        <TextInput type="email" value={memberForm.data.email} onChange={(e) => memberForm.setData('email', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setMemberOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={memberForm.processing}>Add Member</Button>
                    </div>
                </form>
            </Modal>

            {/* Record Payment Modal */}
            <Modal
                open={Boolean(payTarget)}
                onClose={() => setPayTarget(null)}
                title="Record Pledge Instalment"
                description={payTarget ? `${payTarget.member_name} · Outstanding: ${formatMwk(payTarget.outstanding)}` : ''}
            >
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        payForm.post(`/commitments/${payTarget.id}/payments`, {
                            onSuccess: () => {
                                payForm.reset();
                                setPayTarget(null);
                            },
                        });
                    }}
                    className="space-y-4"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Payment Date" required error={payForm.errors.paid_on}>
                            <TextInput
                                type="date"
                                max={new Date().toISOString().slice(0, 10)}
                                value={payForm.data.paid_on}
                                onChange={(e) => payForm.setData('paid_on', e.target.value)}
                                required
                            />
                        </Field>
                        <Field label="Amount (MWK)" required error={payForm.errors.amount} warning={payWarning}>
                            <TextInput
                                type="number"
                                step="0.01"
                                min="0.01"
                                className="font-bold tabular-nums"
                                value={payForm.data.amount}
                                onChange={(e) => payForm.setData('amount', e.target.value)}
                                required
                            />
                        </Field>
                    </div>
                    <Field label="Payment Method" required error={payForm.errors.payment_method_id}>
                        <SelectInput
                            value={payForm.data.payment_method_id}
                            onChange={(e) => payForm.setData('payment_method_id', e.target.value)}
                            required
                        >
                            {paymentMethods.map((pm) => (
                                <option key={pm.id} value={pm.id}>{pm.name}</option>
                            ))}
                        </SelectInput>
                    </Field>
                    <Field
                        label="Transaction Reference"
                        required={Boolean(selectedMethod?.requires_reference)}
                        error={payForm.errors.reference}
                        hint={selectedMethod?.requires_reference ? 'Required for mobile money / bank deposits' : 'Optional for cash'}
                    >
                        <TextInput
                            value={payForm.data.reference}
                            onChange={(e) => payForm.setData('reference', e.target.value)}
                            required={Boolean(selectedMethod?.requires_reference)}
                        />
                    </Field>
                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setPayTarget(null)}>Cancel</Button>
                        <Button type="submit" disabled={payForm.processing}>Issue Receipt &amp; Save</Button>
                    </div>
                </form>
            </Modal>

            {/* Record Campaign Expense Modal */}
            <Modal
                open={expenseOpen}
                onClose={() => setExpenseOpen(false)}
                title="Record Campaign Expense"
                description={`Charged to fund: ${campaign.fund_name || campaign.name}`}
                maxWidth="max-w-2xl"
            >
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        expenseForm.post('/expenses', {
                            forceFormData: true,
                            preserveScroll: true,
                            onSuccess: () => {
                                expenseForm.reset();
                                expenseForm.setData('fund_id', campaign.fund_id || '');
                                expenseForm.setData('expense_date', new Date().toISOString().slice(0, 10));
                                setExpenseOpen(false);
                            },
                        });
                    }}
                    className="space-y-4"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Expense Date" required error={expenseForm.errors.expense_date}>
                            <TextInput
                                type="date"
                                max={new Date().toISOString().slice(0, 10)}
                                value={expenseForm.data.expense_date}
                                onChange={(e) => expenseForm.setData('expense_date', e.target.value)}
                                required
                            />
                        </Field>
                        <Field label="Amount (MWK)" required error={expenseForm.errors.amount} warning={expenseWarning}>
                            <TextInput
                                type="number"
                                step="0.01"
                                min="0.01"
                                className="font-bold tabular-nums"
                                value={expenseForm.data.amount}
                                onChange={(e) => expenseForm.setData('amount', e.target.value)}
                                required
                            />
                        </Field>
                    </div>
                    <Field label="Description" required error={expenseForm.errors.description}>
                        <TextareaInput
                            rows={2}
                            value={expenseForm.data.description}
                            onChange={(e) => expenseForm.setData('description', e.target.value)}
                            placeholder="What was this expense for?"
                            required
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Category" error={expenseForm.errors.expense_category_id}>
                            <SelectInput
                                value={expenseForm.data.expense_category_id}
                                onChange={(e) => expenseForm.setData('expense_category_id', e.target.value)}
                            >
                                <option value="">Uncategorized</option>
                                {expenseCategories.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </SelectInput>
                        </Field>
                        <Field label="Supplier" error={expenseForm.errors.supplier}>
                            <TextInput
                                value={expenseForm.data.supplier}
                                onChange={(e) => expenseForm.setData('supplier', e.target.value)}
                                placeholder="e.g. Game Stores"
                            />
                        </Field>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field label="Quantity" error={expenseForm.errors.quantity}>
                            <TextInput
                                type="number"
                                step="0.01"
                                min="0.01"
                                value={expenseForm.data.quantity}
                                onChange={(e) => expenseForm.setData('quantity', e.target.value)}
                            />
                        </Field>
                        <Field label="Unit Cost" error={expenseForm.errors.unit_cost}>
                            <TextInput
                                type="number"
                                step="0.01"
                                min="0.01"
                                value={expenseForm.data.unit_cost}
                                onChange={(e) => expenseForm.setData('unit_cost', e.target.value)}
                            />
                        </Field>
                        <Field label="Source / Purpose" error={expenseForm.errors.source_specification}>
                            <TextInput
                                value={expenseForm.data.source_specification}
                                onChange={(e) => expenseForm.setData('source_specification', e.target.value)}
                            />
                        </Field>
                    </div>
                    <Field label="Voucher / Receipt (optional)" error={expenseForm.errors.voucher} hint="JPG, PNG, WEBP or PDF — max 5MB">
                        <input
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            onChange={(e) => expenseForm.setData('voucher', e.target.files?.[0] || null)}
                            className="block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100"
                        />
                    </Field>
                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setExpenseOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={expenseForm.processing}>
                            {expenseForm.processing ? 'Saving...' : 'Save Expense'}
                        </Button>
                    </div>
                </form>
            </Modal>

            <VoidModal
                open={Boolean(voidTarget)}
                onClose={() => setVoidTarget(null)}
                postUrl={voidTarget?.url || ''}
                title="Void Record"
                subtitle={voidTarget ? `Void ${voidTarget.label}` : ''}
            />
        </AppLayout>
    );
}
