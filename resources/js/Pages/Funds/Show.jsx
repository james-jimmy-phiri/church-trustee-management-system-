import { Head, Link } from '@inertiajs/react';
import { ArrowDownRight, ArrowLeft, ArrowUpRight } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { StatCard } from '../../Components/ui/StatCard';
import { formatDate, formatMwk } from '../../lib/format';

export default function FundShow({ fund, ledger = [] }) {
    return (
        <AppLayout
            title={fund.name}
            subtitle={`${fund.type_label}${fund.is_restricted ? ' · Restricted Fund' : ''} · Append-only transaction ledger`}
            actions={
                <Link href="/funds">
                    <Button variant="outline" size="sm">
                        <ArrowLeft className="h-4 w-4" />
                        Back to Funds
                    </Button>
                </Link>
            }
        >
            <Head title={fund.name} />

            <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <StatCard title="Current Ledger Balance" value={formatMwk(fund.balance)} subtitle={`${ledger.length} immutable entries`} tone="blue" />
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Ledger History</CardTitle>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Date</th>
                                    <th className="px-5 py-3">Source</th>
                                    <th className="px-5 py-3">Reason / Notes</th>
                                    <th className="px-5 py-3">Recorded By</th>
                                    <th className="px-5 py-3 text-right">Amount</th>
                                    <th className="px-5 py-3 text-right">Running Balance</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {ledger.map((row) => (
                                    <tr key={row.id} className="hover:bg-slate-50/60">
                                        <td className="whitespace-nowrap px-5 py-3 text-slate-600">{formatDate(row.txn_date)}</td>
                                        <td className="px-5 py-3">
                                            <Badge variant={row.is_reversal ? 'rose' : row.direction === 'credit' ? 'blue' : 'slate'}>
                                                {row.is_reversal ? 'Reversal' : row.source_type?.replace(/_/g, ' ')}
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-3 text-xs text-slate-600">{row.reason || '—'}</td>
                                        <td className="px-5 py-3 text-xs text-slate-500">{row.by}</td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right font-semibold">
                                            <span className={`inline-flex items-center gap-1 ${row.direction === 'credit' ? 'text-blue-700' : 'text-rose-600'}`}>
                                                {row.direction === 'credit' ? <ArrowUpRight className="h-3.5 w-3.5" /> : <ArrowDownRight className="h-3.5 w-3.5" />}
                                                {formatMwk(row.amount)}
                                            </span>
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right font-bold text-slate-900">
                                            {formatMwk(row.running_balance)}
                                        </td>
                                    </tr>
                                ))}
                                {ledger.length === 0 && (
                                    <tr>
                                        <td colSpan={6} className="px-5 py-10 text-center text-slate-500">
                                            No transactions posted to this fund yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </AppLayout>
    );
}
