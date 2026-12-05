import { Head, router, useForm, usePage } from '@inertiajs/react';
import { FileText, Pencil, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, TextInput, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { can } from '../../lib/format';

export default function MembersIndex({ members = [], search = '' }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [query, setQuery] = useState(search);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState(null);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: '',
        phone: '',
        email: '',
        is_guest: false,
        is_active: true,
        notes: '',
    });

    function openCreate() {
        setEditing(null);
        reset();
        setModalOpen(true);
    }

    function openEdit(m) {
        setEditing(m);
        setData({
            name: m.name,
            phone: m.phone || '',
            email: m.email || '',
            is_guest: m.is_guest,
            is_active: m.is_active,
            notes: m.notes || '',
        });
        setModalOpen(true);
    }

    function submit(e) {
        e.preventDefault();
        if (editing) {
            put(`/members/${editing.id}`, { onSuccess: () => setModalOpen(false) });
        } else {
            post('/members', { onSuccess: () => { reset(); setModalOpen(false); } });
        }
    }

    return (
        <AppLayout
            title="Members & Custodians"
            subtitle="Church directory for pledge commitments, statements, and equipment custodians"
            actions={
                (can(user, 'members.create') || can(user, 'pledges.create')) && (
                    <Button size="sm" onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        Add Member
                    </Button>
                )
            }
        >
            <Head title="Members" />

            <Card>
                <CardHeader>
                    <CardTitle>Directory ({members.length})</CardTitle>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get('/members', { search: query || undefined }, { preserveState: true });
                        }}
                        className="flex gap-2"
                    >
                        <div className="relative">
                            <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                            <TextInput value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Search name or phone..." className="pl-9 w-56" />
                        </div>
                        <Button type="submit" size="sm" variant="outline">Search</Button>
                    </form>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Name</th>
                                    <th className="px-5 py-3">Contact</th>
                                    <th className="px-5 py-3">Status</th>
                                    <th className="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {members.map((m) => (
                                    <tr key={m.id} className="hover:bg-slate-50/60">
                                        <td className="px-5 py-3">
                                            <p className="font-semibold text-slate-900">{m.name}</p>
                                            {m.is_guest && <Badge variant="blue" className="mt-0.5">Guest</Badge>}
                                        </td>
                                        <td className="px-5 py-3 text-xs text-slate-600">
                                            <p>{m.phone || '—'}</p>
                                            <p className="text-slate-400">{m.email || ''}</p>
                                        </td>
                                        <td className="px-5 py-3">
                                            <Badge variant={m.is_active ? 'blue' : 'slate'}>{m.is_active ? 'Active' : 'Inactive'}</Badge>
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right">
                                            <div className="flex justify-end gap-2">
                                                {m.active_pledges_count > 0 && (
                                                    <a href={`/members/${m.id}/pledge-statement`} target="_blank" rel="noreferrer">
                                                        <Button size="xs" variant="outline">
                                                            <FileText className="h-3.5 w-3.5" />
                                                            Statement PDF
                                                        </Button>
                                                    </a>
                                                )}
                                                {can(user, 'members.manage') && (
                                                    <Button size="xs" variant="ghost" onClick={() => openEdit(m)}>
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {members.length === 0 && (
                                    <tr>
                                        <td colSpan={4} className="px-5 py-10 text-center text-slate-500">No members found.</td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit Member' : 'Add Member'}>
                <form onSubmit={submit} className="space-y-4">
                    <Field label="Full Name" required error={errors.name}>
                        <TextInput value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Phone" error={errors.phone}>
                            <TextInput value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                        </Field>
                        <Field label="Email" error={errors.email}>
                            <TextInput type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} />
                        </Field>
                    </div>
                    <div className="flex gap-6">
                        <label className="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" checked={data.is_guest} onChange={(e) => setData('is_guest', e.target.checked)} />
                            Guest / Visitor
                        </label>
                        {editing && (
                            <label className="flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" checked={data.is_active} onChange={(e) => setData('is_active', e.target.checked)} />
                                Active
                            </label>
                        )}
                    </div>
                    <Field label="Notes" error={errors.notes}>
                        <TextareaInput rows={2} value={data.notes} onChange={(e) => setData('notes', e.target.value)} />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setModalOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={processing}>{editing ? 'Save Changes' : 'Add Member'}</Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
