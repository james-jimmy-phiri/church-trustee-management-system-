import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, UserCheck, UserX } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, TextInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { can } from '../../lib/format';
import { UserAvatar } from '../../Components/ui/UserAvatar';

export default function UsersIndex({ users = [], roles = [] }) {
    const { auth } = usePage().props;
    const currentUser = auth?.user;
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState(null);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: '',
        email: '',
        phone: '',
        password: '',
        roles: ['trustee'],
        must_change_password: true,
    });

    function openCreate() {
        setEditing(null);
        reset();
        setOpen(true);
    }

    function openEdit(u) {
        setEditing(u);
        setData({
            name: u.name,
            email: u.email,
            phone: u.phone || '',
            password: '',
            roles: u.roles || [],
            must_change_password: u.must_change_password,
        });
        setOpen(true);
    }

    function toggleRole(role) {
        const next = data.roles.includes(role)
            ? data.roles.filter((r) => r !== role)
            : [...data.roles, role];
        setData('roles', next);
    }

    function submit(e) {
        e.preventDefault();
        if (editing) {
            put(`/users/${editing.id}`, { onSuccess: () => setOpen(false) });
        } else {
            post('/users', { onSuccess: () => { reset(); setOpen(false); } });
        }
    }

    const roleLabel = (r) => r.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());

    return (
        <AppLayout
            title="Users & Role Assignments"
            subtitle="Accounts are deactivated rather than deleted to preserve audit history"
            actions={
                can(currentUser, 'users.manage') && (
                    <Button size="sm" onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        Add User
                    </Button>
                )
            }
        >
            <Head title="Users & Roles" />

            <Card>
                <CardHeader><CardTitle>System Users ({users.length})</CardTitle></CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="w-14 px-5 py-3"></th>
                                    <th className="px-5 py-3">User</th>
                                    <th className="px-5 py-3">Roles</th>
                                    <th className="px-5 py-3">Status</th>
                                    <th className="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {users.map((u) => (
                                    <tr key={u.id} className="hover:bg-slate-50/60">
                                        <td className="px-5 py-3">
                                            <UserAvatar user={u} size="sm" />
                                        </td>
                                        <td className="px-5 py-3">
                                            <p className="font-semibold text-slate-900">{u.name}</p>
                                            <p className="text-xs text-slate-500">{u.email}{u.phone ? ` · ${u.phone}` : ''}</p>
                                        </td>
                                        <td className="px-5 py-3">
                                            <div className="flex flex-wrap gap-1">
                                                {u.roles.map((r) => (
                                                    <Badge key={r} variant="blue">{roleLabel(r)}</Badge>
                                                ))}
                                            </div>
                                        </td>
                                        <td className="px-5 py-3">
                                            <Badge variant={u.is_active ? 'blue' : 'rose'}>
                                                {u.is_active ? 'Active' : 'Deactivated'}
                                            </Badge>
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right">
                                            {can(currentUser, 'users.manage') && (
                                                <div className="flex justify-end gap-2">
                                                    <Button size="xs" variant="outline" onClick={() => openEdit(u)}>
                                                        <Pencil className="h-3.5 w-3.5" />
                                                        Edit
                                                    </Button>
                                                    {u.id !== currentUser?.id && (
                                                        <Button
                                                            size="xs"
                                                            variant={u.is_active ? 'danger' : 'primary'}
                                                            onClick={() => router.post(`/users/${u.id}/toggle-active`, {}, { preserveScroll: true })}
                                                        >
                                                            {u.is_active ? <UserX className="h-3.5 w-3.5" /> : <UserCheck className="h-3.5 w-3.5" />}
                                                            {u.is_active ? 'Deactivate' : 'Reactivate'}
                                                        </Button>
                                                    )}
                                                </div>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Modal open={open} onClose={() => setOpen(false)} title={editing ? `Edit ${editing.name}` : 'Create System User'}>
                <form onSubmit={submit} className="space-y-4">
                    <Field label="Name" required error={errors.name}>
                        <TextInput value={data.name} onChange={(e) => setData('name', e.target.value)} required />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Email" required error={errors.email}>
                            <TextInput type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} required />
                        </Field>
                        <Field label="Phone" error={errors.phone}>
                            <TextInput value={data.phone} onChange={(e) => setData('phone', e.target.value)} />
                        </Field>
                    </div>
                    <Field label={editing ? 'New Password (leave blank to keep current)' : 'Password'} required={!editing} error={errors.password}>
                        <TextInput type="password" value={data.password} onChange={(e) => setData('password', e.target.value)} required={!editing} />
                    </Field>
                    <Field label="Roles" required error={errors.roles}>
                        <div className="flex flex-wrap gap-2">
                            {roles.map((r) => (
                                <button
                                    key={r}
                                    type="button"
                                    onClick={() => toggleRole(r)}
                                    className={`rounded-lg border px-3 py-1.5 text-xs font-semibold transition cursor-pointer ${
                                        data.roles.includes(r)
                                            ? 'border-blue-600 bg-blue-50 text-blue-700'
                                            : 'border-slate-200 bg-white text-slate-600'
                                    }`}
                                >
                                    {roleLabel(r)}
                                </button>
                            ))}
                        </div>
                    </Field>
                    <label className="flex items-center gap-2 text-sm text-slate-700">
                        <input
                            type="checkbox"
                            checked={data.must_change_password}
                            onChange={(e) => setData('must_change_password', e.target.checked)}
                        />
                        Require password change on next login
                    </label>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
                        <Button type="submit" disabled={processing}>{editing ? 'Save User' : 'Create User'}</Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
