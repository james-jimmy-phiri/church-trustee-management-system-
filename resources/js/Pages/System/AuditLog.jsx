import { Head, router } from '@inertiajs/react';
import { FileDown, Search, Table2 } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { TextInput } from '../../Components/ui/Input';

export default function AuditLog({ activities = [], search = '' }) {
    const [query, setQuery] = useState(search);

    return (
        <AppLayout
            title="System Audit Trail"
            subtitle="Tamper-evident log of logins, failed logins, creates, edits, voids, and exports"
            actions={
                <div className="flex gap-2">
                    <a href="/audit-log/pdf" target="_blank" rel="noreferrer">
                        <Button size="sm" variant="outline">
                            <FileDown className="h-4 w-4" />
                            Export PDF
                        </Button>
                    </a>
                    <a href="/audit-log/csv">
                        <Button size="sm">
                            <Table2 className="h-4 w-4" />
                            Export CSV
                        </Button>
                    </a>
                </div>
            }
        >
            <Head title="Audit Log" />

            <Card>
                <CardHeader>
                    <CardTitle>Activity Events ({activities.length})</CardTitle>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get('/audit-log', { search: query || undefined }, { preserveState: true });
                        }}
                        className="flex gap-2"
                    >
                        <div className="relative">
                            <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" />
                            <TextInput value={query} onChange={(e) => setQuery(e.target.value)} placeholder="Filter action or record..." className="pl-9 w-56" />
                        </div>
                        <Button type="submit" size="sm" variant="outline">Filter</Button>
                    </form>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Timestamp</th>
                                    <th className="px-5 py-3">User</th>
                                    <th className="px-5 py-3">Action</th>
                                    <th className="px-5 py-3">Record</th>
                                    <th className="px-5 py-3">Event</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {activities.map((a) => (
                                    <tr key={a.id} className="hover:bg-slate-50/60">
                                        <td className="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-500">{a.created_at}</td>
                                        <td className="px-5 py-3 font-medium text-slate-900">{a.user}</td>
                                        <td className="px-5 py-3 text-slate-700">{a.description}</td>
                                        <td className="px-5 py-3 text-xs text-slate-500">{a.subject_type || '—'}</td>
                                        <td className="px-5 py-3">{a.event ? <Badge variant="slate">{a.event}</Badge> : '—'}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </AppLayout>
    );
}
