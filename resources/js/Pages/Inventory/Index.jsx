import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowRight, ClipboardCheck, Package, Plus, Wrench } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, SelectInput, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { can, formatMwk } from '../../lib/format';

export default function InventoryIndex({ items = [], categories = [], members = [], conditions = [], filters = {} }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [open, setOpen] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        tag: '',
        name: '',
        inventory_category_id: categories[0]?.id || '',
        quantity: 1,
        serial_number: '',
        purchased_on: '',
        purchase_cost: '',
        condition: 'good',
        location: '',
        custodian_id: '',
        notes: '',
        photo: null,
    });

    const assetQty = Number(data.quantity || 0);
    const assetCost = Number(data.purchase_cost || 0);
    const assetTotalValue = assetQty > 0 && assetCost > 0 ? assetQty * assetCost : null;

    const conditionTone = (c) => {
        if (c === 'good') return 'blue';
        if (c === 'fair') return 'blue';
        if (c === 'needs_repair') return 'amber';
        return 'rose';
    };

    function applyFilter(key, val) {
        router.get('/inventory', { ...filters, [key]: val || undefined }, { preserveState: true, replace: true });
    }

    return (
        <AppLayout
            title="Church Inventory & Assets"
            subtitle="Equipment, instruments, chairs, laptops, custodians, and maintenance history"
            actions={
                <div className="flex gap-2">
                    {can(user, 'inventory.manage') && (
                        <Link href="/stock-take">
                            <Button variant="outline" size="sm">
                                <ClipboardCheck className="h-4 w-4" />
                                Stock-Take
                            </Button>
                        </Link>
                    )}
                    {can(user, 'inventory.create') && (
                        <Button size="sm" onClick={() => setOpen(true)}>
                            <Plus className="h-4 w-4" />
                            Add Asset
                        </Button>
                    )}
                </div>
            }
        >
            <Head title="Inventory" />

            <Card>
                <CardHeader>
                    <CardTitle>Asset Register ({items.length})</CardTitle>
                    <div className="flex flex-wrap gap-2">
                        <SelectInput value={filters.condition || ''} onChange={(e) => applyFilter('condition', e.target.value)} className="w-40">
                            <option value="">All conditions</option>
                            {conditions.map((c) => <option key={c.value} value={c.value}>{c.label}</option>)}
                        </SelectInput>
                        <SelectInput value={filters.category_id || ''} onChange={(e) => applyFilter('category_id', e.target.value)} className="w-44">
                            <option value="">All categories</option>
                            {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                        </SelectInput>
                    </div>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Tag / Item</th>
                                    <th className="px-5 py-3">Category</th>
                                    <th className="px-5 py-3">Condition</th>
                                    <th className="px-5 py-3">Custodian &amp; Location</th>
                                    <th className="px-5 py-3 text-right">Qty</th>
                                    <th className="px-5 py-3 text-right">Details</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {items.map((item) => (
                                    <tr key={item.id} className="hover:bg-slate-50/60">
                                        <td className="px-5 py-3">
                                            <p className="font-mono text-xs font-semibold text-blue-700">{item.tag}</p>
                                            <p className="font-semibold text-slate-900">{item.name}</p>
                                            {item.open_repairs_count > 0 && (
                                                <span className="mt-1 inline-flex items-center gap-1 text-xs font-medium text-amber-700">
                                                    <Wrench className="h-3 w-3" /> {item.open_repairs_count} open repair(s)
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-5 py-3 text-xs text-slate-600">{item.category_name || '—'}</td>
                                        <td className="px-5 py-3">
                                            <Badge variant={conditionTone(item.condition)}>{item.condition_label}</Badge>
                                        </td>
                                        <td className="px-5 py-3 text-xs">
                                            <p className="font-medium text-slate-800">{item.custodian_name || 'Unassigned'}</p>
                                            <p className="text-slate-500">{item.location || 'Main church'}</p>
                                        </td>
                                        <td className="px-5 py-3 text-right font-semibold">{item.quantity}</td>
                                        <td className="px-5 py-3 text-right">
                                            <Link href={`/inventory/${item.id}`} className="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700">
                                                Manage <ArrowRight className="h-3.5 w-3.5" />
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                                {items.length === 0 && (
                                    <tr><td colSpan={6} className="px-5 py-10 text-center text-slate-500">No inventory assets recorded yet.</td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Modal open={open} onClose={() => setOpen(false)} title="Register Church Asset" maxWidth="max-w-xl">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        post('/inventory', {
                            forceFormData: true,
                            onSuccess: () => { reset(); setOpen(false); },
                        });
                    }}
                    className="space-y-4"
                >
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Asset Tag" required error={errors.tag}>
                            <TextInput value={data.tag} onChange={(e) => setData('tag', e.target.value)} placeholder="EN-MUS-001" required />
                        </Field>
                        <Field label="Asset Name" required error={errors.name}>
                            <TextInput value={data.name} onChange={(e) => setData('name', e.target.value)} placeholder="Yamaha Keyboard" required />
                        </Field>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field label="Category">
                            <SelectInput value={data.inventory_category_id} onChange={(e) => setData('inventory_category_id', e.target.value)}>
                                <option value="">Select...</option>
                                {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                            </SelectInput>
                        </Field>
                        <Field label="Quantity" required warning={data.quantity !== '' && assetQty < 1 ? 'Quantity must be at least 1.' : null}>
                            <TextInput type="number" min="1" value={data.quantity} onChange={(e) => setData('quantity', e.target.value)} required />
                        </Field>
                        <Field label="Condition" required>
                            <SelectInput value={data.condition} onChange={(e) => setData('condition', e.target.value)}>
                                {conditions.map((c) => <option key={c.value} value={c.value}>{c.label}</option>)}
                            </SelectInput>
                        </Field>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Custodian">
                            <SelectInput value={data.custodian_id} onChange={(e) => setData('custodian_id', e.target.value)}>
                                <option value="">Unassigned</option>
                                {members.map((m) => <option key={m.id} value={m.id}>{m.name}</option>)}
                            </SelectInput>
                        </Field>
                        <Field label="Location">
                            <TextInput value={data.location} onChange={(e) => setData('location', e.target.value)} placeholder="Main Sanctuary" />
                        </Field>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-3">
                        <Field label="Serial Number">
                            <TextInput value={data.serial_number} onChange={(e) => setData('serial_number', e.target.value)} />
                        </Field>
                        <Field label="Purchase Date">
                            <TextInput type="date" value={data.purchased_on} onChange={(e) => setData('purchased_on', e.target.value)} />
                        </Field>
                        <Field label="Cost per Unit (MWK)" hint={assetTotalValue ? `Total asset value: ${formatMwk(assetTotalValue)}` : 'Optional — cost per unit'}>
                            <TextInput type="number" step="0.01" min="0" value={data.purchase_cost} onChange={(e) => setData('purchase_cost', e.target.value)} />
                        </Field>
                    </div>
                    <Field label="Photo">
                        <input type="file" accept="image/*" onChange={(e) => setData('photo', e.target.files[0] || null)} className="block w-full text-xs text-slate-600" />
                    </Field>
                    <Field label="Notes">
                        <TextareaInput rows={2} value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={processing}>Register Asset</Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
