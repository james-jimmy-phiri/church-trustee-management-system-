import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, History, Image as ImageIcon, Pencil, Plus, Wrench, X } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, SelectInput, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { can, formatDate, formatMwk } from '../../lib/format';

export default function InventoryShow({
    item,
    custodyLogs = [],
    maintenanceLogs = [],
    categories = [],
    members = [],
    conditions = [],
    maintenanceStatuses = [],
    expenses = [],
}) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [repairOpen, setRepairOpen] = useState(false);
    const [editOpen, setEditOpen] = useState(false);
    const [photoOpen, setPhotoOpen] = useState(false);

    const editForm = useForm({
        name: item.name,
        inventory_category_id: item.inventory_category_id || '',
        quantity: item.quantity,
        serial_number: item.serial_number || '',
        condition: item.condition,
        location: item.location || '',
        custodian_id: item.custodian_id || '',
        notes: item.notes || '',
    });

    const repairForm = useForm({
        issue: '',
        reported_on: new Date().toISOString().slice(0, 10),
        status: 'open',
        cost: '',
        expense_id: '',
        resolution_notes: '',
    });

    return (
        <AppLayout
            title={`${item.tag} — ${item.name}`}
            subtitle={`Current custodian: ${item.custodian_name || 'Unassigned'} · Location: ${item.location || 'Unspecified'}`}
            actions={
                <div className="flex gap-2">
                    <Link href="/inventory">
                        <Button variant="outline" size="sm">
                            <ArrowLeft className="h-4 w-4" />
                            Back
                        </Button>
                    </Link>
                    {can(user, 'inventory.manage') && (
                        <>
                            <Button variant="outline" size="sm" onClick={() => setEditOpen(true)}>
                                <Pencil className="h-4 w-4" />
                                Edit Details
                            </Button>
                            <Button size="sm" onClick={() => setRepairOpen(true)}>
                                <Plus className="h-4 w-4" />
                                Log Repair / Issue
                            </Button>
                        </>
                    )}
                </div>
            }
        >
            <Head title={item.name} />

            <div className="grid gap-6 lg:grid-cols-12">
                {/* Asset Details (read-only) */}
                <Card className="lg:col-span-5">
                    <CardHeader>
                        <CardTitle>Asset Details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {item.photo_url ? (
                            <button
                                type="button"
                                onClick={() => setPhotoOpen(true)}
                                className="group relative mb-5 block w-full overflow-hidden rounded-xl"
                            >
                                <img src={item.photo_url} alt={item.name} className="h-56 w-full object-cover transition group-hover:scale-[1.02]" />
                                <span className="absolute bottom-2 right-2 flex items-center gap-1.5 rounded-lg bg-slate-950/70 px-2.5 py-1 text-xs font-medium text-white opacity-0 backdrop-blur transition group-hover:opacity-100">
                                    <ImageIcon className="h-3.5 w-3.5" />
                                    View full photo
                                </span>
                            </button>
                        ) : (
                            <div className="mb-5 flex h-40 w-full items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 text-slate-400">
                                <div className="text-center">
                                    <ImageIcon className="mx-auto mb-1.5 h-8 w-8" />
                                    <p className="text-xs">No photo uploaded</p>
                                </div>
                            </div>
                        )}

                        <dl className="grid grid-cols-2 gap-x-4 gap-y-4 text-sm">
                            <div>
                                <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Asset Tag</dt>
                                <dd className="mt-0.5 font-mono font-semibold text-slate-900">{item.tag}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Category</dt>
                                <dd className="mt-0.5 font-medium text-slate-900">{item.category_name || 'Uncategorized'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Condition</dt>
                                <dd className="mt-0.5"><Badge variant={item.condition === 'excellent' ? 'blue' : item.condition === 'good' ? 'blue' : 'amber'}>{item.condition_label}</Badge></dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Quantity</dt>
                                <dd className="mt-0.5 font-semibold text-slate-900">{item.quantity}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Serial Number</dt>
                                <dd className="mt-0.5 font-mono text-slate-900">{item.serial_number || '—'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Purchased On</dt>
                                <dd className="mt-0.5 text-slate-900">{item.purchased_on ? formatDate(item.purchased_on) : '—'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Purchase Cost</dt>
                                <dd className="mt-0.5 font-semibold text-slate-900">{item.purchase_cost !== null ? formatMwk(item.purchase_cost) : '—'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Location</dt>
                                <dd className="mt-0.5 text-slate-900">{item.location || '—'}</dd>
                            </div>
                            <div className="col-span-2">
                                <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Current Custodian</dt>
                                <dd className="mt-0.5 font-medium text-slate-900">{item.custodian_name || 'Unassigned'}</dd>
                            </div>
                            {item.notes && (
                                <div className="col-span-2">
                                    <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">Notes</dt>
                                    <dd className="mt-0.5 whitespace-pre-line text-slate-700">{item.notes}</dd>
                                </div>
                            )}
                        </dl>
                    </CardContent>
                </Card>

                {/* Custody & Maintenance History */}
                <div className="space-y-6 lg:col-span-7">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Wrench className="h-4 w-4 text-amber-600" />
                                Repairs &amp; Maintenance Logs
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="p-0">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-5 py-3">Date</th>
                                            <th className="px-5 py-3">Issue &amp; Linked Expense</th>
                                            <th className="px-5 py-3">Status</th>
                                            <th className="px-5 py-3 text-right">Cost</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {maintenanceLogs.map((m) => (
                                            <tr key={m.id}>
                                                <td className="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{formatDate(m.reported_on)}</td>
                                                <td className="px-5 py-3">
                                                    <p className="font-medium text-slate-900">{m.issue}</p>
                                                    {m.expense_description && (
                                                        <p className="text-xs text-blue-700">Linked Voucher: {m.expense_description}</p>
                                                    )}
                                                </td>
                                                <td className="px-5 py-3">
                                                    <Badge variant={m.status === 'resolved' ? 'blue' : 'amber'}>{m.status_label}</Badge>
                                                </td>
                                                <td className="px-5 py-3 text-right font-semibold">
                                                    {m.cost !== null ? formatMwk(m.cost) : '—'}
                                                </td>
                                            </tr>
                                        ))}
                                        {maintenanceLogs.length === 0 && (
                                            <tr><td colSpan={4} className="px-5 py-6 text-center text-xs text-slate-500">No repairs logged.</td></tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <History className="h-4 w-4 text-slate-600" />
                                Custody Handover History
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="p-0">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-5 py-3">Date</th>
                                            <th className="px-5 py-3">From → To</th>
                                            <th className="px-5 py-3">Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {custodyLogs.map((c) => (
                                            <tr key={c.id}>
                                                <td className="px-5 py-3 text-xs text-slate-500">{formatDate(c.handed_over_on)}</td>
                                                <td className="px-5 py-3 text-xs font-medium text-slate-800">{c.from_member} → {c.to_member}</td>
                                                <td className="px-5 py-3 text-xs text-slate-500">{c.notes}</td>
                                            </tr>
                                        ))}
                                        {custodyLogs.length === 0 && (
                                            <tr><td colSpan={3} className="px-5 py-6 text-center text-xs text-slate-500">No handover history yet.</td></tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <Modal open={repairOpen} onClose={() => setRepairOpen(false)} title="Log Repair / Maintenance Issue">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        repairForm.post(`/inventory/${item.id}/maintenance`, {
                            onSuccess: () => { repairForm.reset(); setRepairOpen(false); },
                        });
                    }}
                    className="space-y-4"
                >
                    <Field label="Issue Description" required error={repairForm.errors.issue}>
                        <TextInput value={repairForm.data.issue} onChange={(e) => repairForm.setData('issue', e.target.value)} required />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field label="Date Reported" required>
                            <TextInput type="date" value={repairForm.data.reported_on} onChange={(e) => repairForm.setData('reported_on', e.target.value)} required />
                        </Field>
                        <Field label="Status">
                            <SelectInput value={repairForm.data.status} onChange={(e) => repairForm.setData('status', e.target.value)}>
                                {maintenanceStatuses.map((s) => <option key={s.value} value={s.value}>{s.label}</option>)}
                            </SelectInput>
                        </Field>
                        <Field label="Cost (MWK)">
                            <TextInput type="number" step="0.01" min="0" value={repairForm.data.cost} onChange={(e) => repairForm.setData('cost', e.target.value)} />
                        </Field>
                    </div>
                    <Field label="Linked Expense Voucher (Optional)">
                        <SelectInput value={repairForm.data.expense_id} onChange={(e) => repairForm.setData('expense_id', e.target.value)}>
                            <option value="">None</option>
                            {expenses.map((exp) => <option key={exp.id} value={exp.id}>{exp.label}</option>)}
                        </SelectInput>
                    </Field>
                    <Field label="Resolution Notes">
                        <TextareaInput rows={2} value={repairForm.data.resolution_notes} onChange={(e) => repairForm.setData('resolution_notes', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setRepairOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={repairForm.processing}>Save Maintenance Log</Button>
                    </div>
                </form>
            </Modal>

            <Modal open={editOpen} onClose={() => setEditOpen(false)} title={`Edit ${item.tag} — ${item.name}`} maxWidth="max-w-2xl">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        editForm.put(`/inventory/${item.id}`, {
                            preserveScroll: true,
                            onSuccess: () => setEditOpen(false),
                        });
                    }}
                    className="space-y-4"
                >
                    <Field label="Name" required error={editForm.errors.name}>
                        <TextInput value={editForm.data.name} onChange={(e) => editForm.setData('name', e.target.value)} required />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Category" error={editForm.errors.inventory_category_id}>
                            <SelectInput value={editForm.data.inventory_category_id} onChange={(e) => editForm.setData('inventory_category_id', e.target.value)}>
                                <option value="">None</option>
                                {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                            </SelectInput>
                        </Field>
                        <Field label="Condition" required error={editForm.errors.condition}>
                            <SelectInput value={editForm.data.condition} onChange={(e) => editForm.setData('condition', e.target.value)}>
                                {conditions.map((c) => <option key={c.value} value={c.value}>{c.label}</option>)}
                            </SelectInput>
                        </Field>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Quantity" required error={editForm.errors.quantity}>
                            <TextInput type="number" min="1" value={editForm.data.quantity} onChange={(e) => editForm.setData('quantity', e.target.value)} required />
                        </Field>
                        <Field label="Serial Number" error={editForm.errors.serial_number}>
                            <TextInput value={editForm.data.serial_number} onChange={(e) => editForm.setData('serial_number', e.target.value)} />
                        </Field>
                    </div>
                    <Field label="Custodian (Handover)" hint="Changing custodian logs an entry in custody history" error={editForm.errors.custodian_id}>
                        <SelectInput value={editForm.data.custodian_id} onChange={(e) => editForm.setData('custodian_id', e.target.value)}>
                            <option value="">Unassigned</option>
                            {members.map((m) => <option key={m.id} value={m.id}>{m.name}</option>)}
                        </SelectInput>
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Location" error={editForm.errors.location}>
                            <TextInput value={editForm.data.location} onChange={(e) => editForm.setData('location', e.target.value)} />
                        </Field>
                    </div>
                    <Field label="Notes" error={editForm.errors.notes}>
                        <TextareaInput rows={3} value={editForm.data.notes} onChange={(e) => editForm.setData('notes', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setEditOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={editForm.processing}>Save Changes</Button>
                    </div>
                </form>
            </Modal>

            {photoOpen && item.photo_url && (
                <div
                    className="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/80 p-6 backdrop-blur-sm"
                    onClick={() => setPhotoOpen(false)}
                >
                    <button
                        type="button"
                        onClick={() => setPhotoOpen(false)}
                        className="absolute right-5 top-5 rounded-full bg-white/10 p-2 text-white hover:bg-white/20"
                    >
                        <X className="h-5 w-5" />
                    </button>
                    <img
                        src={item.photo_url}
                        alt={item.name}
                        className="max-h-[85vh] max-w-full rounded-xl object-contain shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    />
                </div>
            )}
        </AppLayout>
    );
}
