import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Lock, Unlock } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { Field, TextareaInput } from '../../Components/ui/Input';
import { Modal } from '../../Components/ui/Modal';
import { can } from '../../lib/format';

export default function AccountingPeriods({ periods = [] }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const [unlockTarget, setUnlockTarget] = useState(null);
    const { data, setData, post, processing, errors, reset } = useForm({ reason: '' });

    return (
        <AppLayout
            title="Accounting Periods"
            subtitle="Trustees lock completed months; reopening a closed period requires the unlock permission and a reason"
        >
            <Head title="Accounting Periods" />

            <Card>
                <CardHeader><CardTitle>Monthly Periods</CardTitle></CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Period</th>
                                    <th className="px-5 py-3">Status</th>
                                    <th className="px-5 py-3">Audit Info</th>
                                    <th className="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {periods.map((p) => (
                                    <tr key={p.id}>
                                        <td className="px-5 py-3 font-semibold text-slate-900">{p.label}</td>
                                        <td className="px-5 py-3">
                                            <Badge variant={p.status === 'closed' ? 'rose' : 'blue'}>
                                                {p.status_label}
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-3 text-xs text-slate-500">
                                            {p.closed_by && `Closed by ${p.closed_by} (${p.closed_at})`}
                                            {p.unlock_reason && ` · Unlocked by ${p.unlocked_by}: ${p.unlock_reason}`}
                                        </td>
                                        <td className="px-5 py-3 text-right">
                                            {p.status === 'open' && can(user, 'periods.close') && (
                                                <Button
                                                    size="xs"
                                                    variant="outline"
                                                    onClick={() => router.post(`/periods/${p.id}/close`, {}, { preserveScroll: true })}
                                                >
                                                    <Lock className="h-3.5 w-3.5" />
                                                    Close Month
                                                </Button>
                                            )}
                                            {p.status === 'closed' && can(user, 'periods.unlock') && (
                                                <Button size="xs" variant="amber" onClick={() => setUnlockTarget(p)}>
                                                    <Unlock className="h-3.5 w-3.5" />
                                                    Unlock
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {periods.length === 0 && (
                                    <tr><td colSpan={4} className="px-5 py-10 text-center text-slate-500">Periods are created automatically when transactions are posted.</td></tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Modal open={Boolean(unlockTarget)} onClose={() => setUnlockTarget(null)} title={`Unlock ${unlockTarget?.label}`}>
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        post(`/periods/${unlockTarget.id}/unlock`, {
                            onSuccess: () => { reset(); setUnlockTarget(null); },
                        });
                    }}
                    className="space-y-4"
                >
                    <Field label="Reason for unlocking" required error={errors.reason}>
                        <TextareaInput rows={2} value={data.reason} onChange={(e) => setData('reason', e.target.value)} required />
                    </Field>
                    <div className="flex justify-end gap-2">
                        <Button variant="outline" onClick={() => setUnlockTarget(null)}>Cancel</Button>
                        <Button type="submit" variant="amber" disabled={processing}>Unlock Period</Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
