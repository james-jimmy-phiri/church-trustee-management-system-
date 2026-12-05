import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Check, Eye, Plus, Undo2, X } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, SelectInput, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { VoidModal } from '../../Components/ui/VoidModal';
import { can, formatDate, formatMwk } from '../../lib/format';

export default function ExpensesIndex({ expenses = [], funds = [], categories = [], statuses = [], filters = {} }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [createOpen, setCreateOpen] = useState(false);
    const [approveTarget, setApproveTarget] = useState(null);
    const [rejectTarget, setRejectTarget] = useState(null);
    const [voidTarget, setVoidTarget] = useState(null);

    const today = new Date().toISOString().slice(0, 10);
    const { data, setData, post, processing, errors, reset } = useForm({
        expense_date: today,
        fund_id: funds[0]?.id || '',
        expense_category_id: '',
        supplier: '',
        quantity: '',
        unit_cost: '',
        amount: '',
        source_specification: '',
        description: '',
        voucher: null,
    });

    const approveForm = useForm({ comment: '' });
    const rejectForm = useForm({ comment: '' });

    const selectedFund = funds.find((f) => String(f.id) === String(data.fund_id));
    const needsSourceSpec = selectedFund && selectedFund.type === 'other';
    const numericAmount = Number(data.amount || 0);
    const exceedsBalance = selectedFund && numericAmount > selectedFund.balance;
    const qty = Number(data.quantity || 0);
    const unit = Number(data.unit_cost || 0);
    const qtyUnitTotal = qty > 0 && unit > 0 ? qty * unit : null;
    const amountMismatch = qtyUnitTotal !== null && numericAmount > 0 && Math.abs(qtyUnitTotal - numericAmount) > 0.01;
    const amountWarning = [
        exceedsBalance && selectedFund
            ? `Exceeds ${selectedFund.name} balance (${formatMwk(selectedFund.balance)}) — will post as an over-balance entry.`
            : null,
        amountMismatch ? `Qty × unit cost = ${formatMwk(qtyUnitTotal)} — differs from the entered total.` : null,
    ].filter(Boolean).join(' ');

    function updateQtyOrUnit(field, val) {
        const qty = field === 'quantity' ? Number(val || 0) : Number(data.quantity || 0);
        const unit = field === 'unit_cost' ? Number(val || 0) : Number(data.unit_cost || 0);
        setData((prev) => ({
            ...prev,
            [field]: val,
            amount: qty > 0 && unit > 0 ? (qty * unit).toFixed(2) : prev.amount,
        }));
    }

    function submitExpense(e) {
        e.preventDefault();
        post('/expenses', {
            forceFormData: true,
            onSuccess: () => {
                reset();
                setCreateOpen(false);
            },
        });
    }

    const statusBadge = (status) => {
        if (status === 'approved') return 'blue';
        if (status === 'rejected' || status === 'voided') return 'rose';
        if (status === 'pending_override') return 'amber';
        return 'blue';
    };

    function applyFilter(key, val) {
        router.get('/expenses', { ...filters, [key]: val || undefined }, { preserveState: true, replace: true });
    }

    return (
        <AppLayout
            title="Expenses"
            subtitle="Record fund-tagged expenses with voucher uploads — posted directly to the ledger"
            actions={
                can(user, 'expenses.create') && (
                    <Button size="sm" onClick={() => setCreateOpen(true)}>
                        <Plus className="h-4 w-4" />
                        Record Expense
                    </Button>
                )
            }
        >
            <Head title="Expenses" />

            <Card>
                <CardHeader>
                    <CardTitle>Expense Ledger</CardTitle>
                    <div className="flex flex-wrap gap-2">
                        <SelectInput value={filters.status || ''} onChange={(e) => applyFilter('status', e.target.value)} className="w-44">
                            <option value="">All statuses</option>
                            {statuses.map((s) => (
                                <option key={s.value} value={s.value}>{s.label}</option>
                            ))}
                        </SelectInput>
                        <SelectInput value={filters.fund_id || ''} onChange={(e) => applyFilter('fund_id', e.target.value)} className="w-48">
                            <option value="">All funds</option>
                            {funds.map((f) => (
                                <option key={f.id} value={f.id}>{f.name}</option>
                            ))}
                        </SelectInput>
                    </div>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Date</th>
                                    <th className="px-5 py-3">Description &amp; Details</th>
                                    <th className="px-5 py-3">Fund Source</th>
                                    <th className="px-5 py-3 text-right">Amount</th>
                                    <th className="px-5 py-3">Status</th>
                                    <th className="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {expenses.map((e) => (
                                    <tr key={e.id} className={e.is_voided ? 'bg-rose-50/40 text-slate-400' : 'hover:bg-slate-50/60'}>
                                        <td className="whitespace-nowrap px-5 py-3 text-slate-600">{formatDate(e.expense_date)}</td>
                                        <td className="px-5 py-3">
                                            <p className="font-semibold text-slate-900">{e.description}</p>
                                            <p className="text-xs text-slate-500">
                                                {[e.category_name, e.supplier, e.quantity ? `${e.quantity} × ${formatMwk(e.unit_cost)}` : null]
                                                    .filter(Boolean)
                                                    .join(' · ') || '—'}
                                            </p>
                                            {e.source_specification && (
                                                <p className="mt-0.5 text-xs text-slate-500">Source: {e.source_specification}</p>
                                            )}
                                        </td>
                                        <td className="px-5 py-3 text-xs font-medium text-slate-700">{e.fund_name}</td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right font-bold text-slate-900">{formatMwk(e.amount)}</td>
                                        <td className="px-5 py-3">
                                            <Badge variant={statusBadge(e.status)}>{e.status_label}</Badge>
                                            {e.approved_by_name && <p className="mt-0.5 text-[11px] text-slate-500">By {e.approved_by_name}</p>}
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right">
                                            <div className="flex justify-end gap-1.5">
                                                {e.voucher_url && (
                                                    <a href={e.voucher_url} target="_blank" rel="noreferrer">
                                                        <Button size="xs" variant="ghost" title="View Voucher">
                                                            <Eye className="h-3.5 w-3.5" />
                                                        </Button>
                                                    </a>
                                                )}
                                                {e.is_pending && can(user, 'expenses.approve') && user?.id !== e.created_by && (
                                                    <>
                                                        <Button size="xs" onClick={() => setApproveTarget(e)}>
                                                            <Check className="h-3.5 w-3.5" />
                                                            Approve
                                                        </Button>
                                                        <Button size="xs" variant="danger" onClick={() => setRejectTarget(e)}>
                                                            <X className="h-3.5 w-3.5" />
                                                        </Button>
                                                    </>
                                                )}
                                                {e.status === 'approved' && !e.is_voided && can(user, 'expenses.void') && (
                                                    <Button size="xs" variant="outline" onClick={() => setVoidTarget(e)}>
                                                        <Undo2 className="h-3.5 w-3.5" />
                                                        Void
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {expenses.length === 0 && (
                                    <tr>
                                        <td colSpan={6} className="px-5 py-10 text-center text-slate-500">
                                            No expenses recorded yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            {/* Record Expense Modal */}
            <Modal open={createOpen} onClose={() => setCreateOpen(false)} title="Record Expense" maxWidth="max-w-xl">
                <form onSubmit={submitExpense} className="space-y-4">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Expense Date" required error={errors.expense_date}>
                            <TextInput type="date" max={today} value={data.expense_date} onChange={(e) => setData('expense_date', e.target.value)} required />
                        </Field>
                        <Field
                            label="Fund / Source"
                            required
                            error={errors.fund_id}
                            hint={
                                selectedFund
                                    ? `${selectedFund.campaign_name ? `[Campaign: ${selectedFund.campaign_name}] ` : ''}Available: ${formatMwk(selectedFund.balance)}`
                                    : ''
                            }
                        >
                            <SelectInput value={data.fund_id} onChange={(e) => setData('fund_id', e.target.value)} required>
                                <option value="">Select fund...</option>
                                {funds.map((f) => (
                                    <option key={f.id} value={f.id}>
                                        {f.name} ({formatMwk(f.balance)})
                                    </option>
                                ))}
                            </SelectInput>
                        </Field>
                    </div>

                    {needsSourceSpec && (
                        <Field
                            label="Specific source / purpose details"
                            required
                            error={errors.source_specification}
                        >
                            <TextInput
                                value={data.source_specification}
                                onChange={(e) => setData('source_specification', e.target.value)}
                                required
                                placeholder="Specify donor or source..."
                            />
                        </Field>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Category" error={errors.expense_category_id}>
                            <SelectInput value={data.expense_category_id} onChange={(e) => setData('expense_category_id', e.target.value)}>
                                <option value="">Select category...</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.id}>{c.name}</option>
                                ))}
                            </SelectInput>
                        </Field>
                        <Field label="Supplier / Payee" error={errors.supplier}>
                            <TextInput value={data.supplier} onChange={(e) => setData('supplier', e.target.value)} placeholder="Vendor name..." />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field label="Quantity" error={errors.quantity}>
                            <TextInput type="number" step="0.01" min="0" value={data.quantity} onChange={(e) => updateQtyOrUnit('quantity', e.target.value)} />
                        </Field>
                        <Field label="Unit Cost (MWK)" error={errors.unit_cost}>
                            <TextInput type="number" step="0.01" min="0" value={data.unit_cost} onChange={(e) => updateQtyOrUnit('unit_cost', e.target.value)} />
                        </Field>
                        <Field label="Total (MWK)" required error={errors.amount} warning={amountWarning || null}>
                            <TextInput
                                type="number"
                                step="0.01"
                                min="0.01"
                                className="font-bold"
                                value={data.amount}
                                onChange={(e) => setData('amount', e.target.value)}
                                required
                            />
                        </Field>
                    </div>

                    <Field label="Description" required error={errors.description}>
                        <TextareaInput rows={2} value={data.description} onChange={(e) => setData('description', e.target.value)} required />
                    </Field>

                    <Field label="Voucher / Receipt Attachment" error={errors.voucher}>
                        <input
                            type="file"
                            accept="image/*,.pdf"
                            onChange={(e) => setData('voucher', e.target.files[0] || null)}
                            className="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:font-semibold file:text-slate-700"
                        />
                    </Field>

                    <div className="flex justify-end gap-2 pt-2">
                        <Button variant="outline" onClick={() => setCreateOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={processing}>{processing ? 'Submitting...' : 'Submit Expense'}</Button>
                    </div>
                </form>
            </Modal>

            {/* Approve Modal */}
            <Modal open={Boolean(approveTarget)} onClose={() => setApproveTarget(null)} title="Approve Expense">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        approveForm.post(`/expenses/${approveTarget.id}/approve`, {
                            onSuccess: () => {
                                approveForm.reset();
                                setApproveTarget(null);
                            },
                        });
                    }}
                    className="space-y-4"
                >
                    <p className="text-sm text-slate-600">
                        Approve <strong>{approveTarget?.description}</strong> for{' '}
                        <strong className="text-blue-700">{formatMwk(approveTarget?.amount)}</strong>?
                    </p>
                    <Field label="Approval Comment (Optional)">
                        <TextareaInput rows={2} value={approveForm.data.comment} onChange={(e) => approveForm.setData('comment', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setApproveTarget(null)}>Cancel</Button>
                        <Button type="submit" disabled={approveForm.processing}>Approve &amp; Debit Fund</Button>
                    </div>
                </form>
            </Modal>

            {/* Reject Modal */}
            <Modal open={Boolean(rejectTarget)} onClose={() => setRejectTarget(null)} title="Reject Expense">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        rejectForm.post(`/expenses/${rejectTarget.id}/reject`, {
                            onSuccess: () => {
                                rejectForm.reset();
                                setRejectTarget(null);
                            },
                        });
                    }}
                    className="space-y-4"
                >
                    <Field label="Reason for rejection" required error={rejectForm.errors.comment}>
                        <TextareaInput rows={2} value={rejectForm.data.comment} onChange={(e) => rejectForm.setData('comment', e.target.value)} required />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setRejectTarget(null)}>Cancel</Button>
                        <Button type="submit" variant="danger" disabled={rejectForm.processing}>Reject Expense</Button>
                    </div>
                </form>
            </Modal>

            <VoidModal
                open={Boolean(voidTarget)}
                onClose={() => setVoidTarget(null)}
                postUrl={voidTarget ? `/expenses/${voidTarget.id}/void` : ''}
                title="Void Approved Expense"
                subtitle={voidTarget ? `Reverse ${formatMwk(voidTarget.amount)} (${voidTarget.description}) back into the fund` : ''}
            />
        </AppLayout>
    );
}
