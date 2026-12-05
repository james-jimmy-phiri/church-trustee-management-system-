import { Head, router, usePage } from '@inertiajs/react';
import { FileDown, Info, Table2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { FinancialChart } from '../../Components/charts/FinancialChart';
import { Field, SelectInput, TextInput } from '../../Components/ui/Input';
import { StatCard } from '../../Components/ui/StatCard';
import { can, formatDate, formatMwk } from '../../lib/format';

const REPORT_INFO = {
    fund_statement: {
        title: 'Monthly Fund Statement',
        description:
            'A complete picture of every church fund: what each fund held at the start of the period, money received (offerings, pledge payments, transfers in), money spent, and the closing balance. Use it to verify the books add up.',
    },
    offerings: {
        title: 'Weekly Offering Summary',
        description:
            'Shows offering income week by week, split between Church Services and Sunday School, plus a breakdown by service or class. Use it to spot trends and confirm giving is consistent.',
    },
    pledges: {
        title: 'Pledge Progress & Overdue',
        description:
            'Tracks every pledge campaign: how much was pledged, collected so far, and what remains in each campaign fund — including members whose commitments are overdue.',
    },
    expenses: {
        title: 'Expense Register',
        description:
            'Every approved expense in the period, grouped by fund and category, with supplier details. Use it to audit spending and confirm vouchers are attached.',
    },
    assets: {
        title: 'Asset Register & Stock-Take',
        description:
            'The full inventory of church assets — tags, custodians, condition, and purchase value — together with the latest stock-take results.',
    },
    tithing: {
        title: 'Tithing Report (Pastor Only)',
        description:
            'Private pastoral tithing records: income received and expenses made from the tithe fund, with opening and closing balances. Visible to authorised leadership only.',
    },
};

function monthKey(dateStr) {
    const d = new Date(dateStr);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
}

function monthLabel(key) {
    const [y, m] = key.split('-');
    return new Date(Number(y), Number(m) - 1, 1).toLocaleDateString('en-US', { month: 'short', year: '2-digit' });
}

export default function ReportsIndex({ reportType, from, until, availableTypes = [], reportData = {} }) {
    const { auth } = usePage().props;
    const user = auth?.user;

    function updateParam(params) {
        router.get('/reports', { type: reportType, from, until, ...params }, { preserveState: true, replace: true });
    }

    const queryParams = `type=${encodeURIComponent(reportType)}&from=${encodeURIComponent(from)}&until=${encodeURIComponent(until)}`;
    const info = REPORT_INFO[reportType] || { title: 'Report', description: '' };

    /* ---------- Chart data builders ---------- */

    const fundChartData = (reportData.rows || []).map((r) => ({
        label: r.fund.length > 18 ? `${r.fund.slice(0, 16)}…` : r.fund,
        full_label: r.fund,
        income: r.income,
        expenses: r.expenses,
    }));

    const offeringChartData = (reportData.by_week || []).map((w) => ({
        label: w.week_label.replace('Week of ', ''),
        full_label: w.week_label,
        church_service: w.church_service,
        sunday_school: w.sunday_school,
        total: w.total,
    }));

    const pledgeChartData = (reportData.campaigns || []).map((c) => ({
        label: c.name.length > 18 ? `${c.name.slice(0, 16)}…` : c.name,
        full_label: c.name,
        target: c.target,
        collected: c.collected,
    }));

    const expenseChartData = (reportData.by_category || []).map((c) => ({
        label: c.name.length > 18 ? `${c.name.slice(0, 16)}…` : c.name,
        full_label: `${c.name} (${c.count})`,
        total: c.total,
    }));

    const assetConditionCounts = (reportData.items || []).reduce((acc, item) => {
        const label = String(item.condition || 'unknown').replace(/\b\w/g, (l) => l.toUpperCase());
        acc[label] = (acc[label] || 0) + 1;
        return acc;
    }, {});
    const assetChartData = Object.entries(assetConditionCounts).map(([label, count]) => ({
        label,
        full_label: label,
        count,
    }));

    const titheMonthly = {};
    (reportData.tithes || []).forEach((t) => {
        const key = monthKey(t.received_on);
        titheMonthly[key] = titheMonthly[key] || { income: 0, expenses: 0 };
        titheMonthly[key].income += Number(t.amount || 0);
    });
    (reportData.expenses || []).forEach((e) => {
        const key = monthKey(e.expense_date);
        titheMonthly[key] = titheMonthly[key] || { income: 0, expenses: 0 };
        titheMonthly[key].expenses += Number(e.amount || 0);
    });
    const titheChartData = Object.keys(titheMonthly)
        .sort()
        .map((key) => ({
            label: monthLabel(key),
            full_label: monthLabel(key),
            income: Math.round(titheMonthly[key].income * 100) / 100,
            expenses: Math.round(titheMonthly[key].expenses * 100) / 100,
        }));

    return (
        <AppLayout
            title="Financial & Stewardship Reports"
            subtitle="Interactive reports with PDF and Excel/CSV exports"
            actions={
                can(user, 'reports.export') && (
                    <div className="flex gap-2">
                        <a href={`/reports/pdf?${queryParams}`} target="_blank" rel="noreferrer">
                            <Button size="sm" variant="outline">
                                <FileDown className="h-4 w-4" />
                                Download PDF
                            </Button>
                        </a>
                        <a href={`/reports/csv?${queryParams}`}>
                            <Button size="sm">
                                <Table2 className="h-4 w-4" />
                                Download CSV
                            </Button>
                        </a>
                    </div>
                )
            }
        >
            <Head title="Reports" />

            {/* Report selector + description */}
            <Card className="mb-6">
                <CardContent className="space-y-4">
                    <div className="grid gap-4 md:grid-cols-3">
                        <Field label="Report Type">
                            <SelectInput value={reportType} onChange={(e) => updateParam({ type: e.target.value })}>
                                {availableTypes.map((t) => (
                                    <option key={t.value} value={t.value}>{t.label}</option>
                                ))}
                            </SelectInput>
                        </Field>
                        {!['pledges', 'assets'].includes(reportType) && (
                            <>
                                <Field label="From Date">
                                    <TextInput type="date" value={from} onChange={(e) => updateParam({ from: e.target.value })} />
                                </Field>
                                <Field label="Until Date">
                                    <TextInput type="date" value={until} onChange={(e) => updateParam({ until: e.target.value })} />
                                </Field>
                            </>
                        )}
                    </div>
                    <div className="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/60 px-4 py-3">
                        <Info className="mt-0.5 h-4 w-4 shrink-0 text-blue-600" />
                        <div>
                            <p className="text-sm font-semibold text-blue-900">{info.title}</p>
                            <p className="mt-0.5 text-sm leading-relaxed text-blue-800/80">{info.description}</p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            {/* ============ FUND STATEMENT ============ */}
            {reportType === 'fund_statement' && (
                <>
                    <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard title="Opening Total" value={formatMwk(reportData.totals?.opening)} subtitle="All funds at period start" tone="slate" />
                        <StatCard title="Period Income" value={formatMwk(reportData.totals?.income)} subtitle="Offerings, pledges & transfers in" tone="blue" />
                        <StatCard title="Period Expenses" value={formatMwk(reportData.totals?.expenses)} subtitle="Approved spending this period" tone="rose" />
                        <StatCard title="Closing Total" value={formatMwk(reportData.totals?.closing)} subtitle="All funds at period end" tone="blue" />
                    </div>
                    <Card className="mb-6">
                        <CardHeader>
                            <CardTitle>Income vs Expenses by Fund</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <FinancialChart
                                data={fundChartData}
                                mode="bar"
                                series={[
                                    { key: 'income', label: 'Income', color: '#2563eb' },
                                    { key: 'expenses', label: 'Expenses', color: '#f43f5e' },
                                ]}
                            />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader><CardTitle>Monthly Financial Statement by Fund</CardTitle></CardHeader>
                        <CardContent className="p-0">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr>
                                            <th className="px-5 py-3">Fund</th>
                                            <th className="px-5 py-3">Type</th>
                                            <th className="px-5 py-3 text-right">Opening</th>
                                            <th className="px-5 py-3 text-right">Income</th>
                                            <th className="px-5 py-3 text-right">Expenses</th>
                                            <th className="px-5 py-3 text-right">Net Transfers</th>
                                            <th className="px-5 py-3 text-right">Closing</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.rows || []).map((r, i) => (
                                            <tr key={i}>
                                                <td className="px-5 py-3 font-semibold text-slate-900">{r.fund}</td>
                                                <td className="px-5 py-3 text-xs text-slate-500">{r.type}</td>
                                                <td className="px-5 py-3 text-right">{formatMwk(r.opening)}</td>
                                                <td className="px-5 py-3 text-right text-blue-700">{formatMwk(r.income)}</td>
                                                <td className="px-5 py-3 text-right text-rose-600">{formatMwk(r.expenses)}</td>
                                                <td className="px-5 py-3 text-right">{formatMwk(r.net_transfers)}</td>
                                                <td className="px-5 py-3 text-right font-bold">{formatMwk(r.closing)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>
                </>
            )}

            {/* ============ OFFERINGS ============ */}
            {reportType === 'offerings' && (
                <>
                    <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard title="Total Offerings" value={formatMwk(reportData.totals?.total)} subtitle={`${reportData.totals?.count || 0} recorded entries`} tone="blue" />
                        <StatCard title="Church Services" value={formatMwk(reportData.totals?.church_service)} tone="slate" />
                        <StatCard title="Sunday School" value={formatMwk(reportData.totals?.sunday_school)} tone="blue" />
                        <StatCard title="Avg per Week" value={formatMwk(offeringChartData.length ? reportData.totals?.total / offeringChartData.length : 0)} tone="slate" />
                    </div>
                    <Card className="mb-6">
                        <CardHeader>
                            <CardTitle>Weekly Offering Trend</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <FinancialChart
                                data={offeringChartData}
                                mode="bar"
                                series={[
                                    { key: 'church_service', label: 'Church Service', color: '#2563eb' },
                                    { key: 'sunday_school', label: 'Sunday School', color: '#38bdf8' },
                                ]}
                            />
                        </CardContent>
                    </Card>
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardHeader><CardTitle>By Service / Sunday School Class</CardTitle></CardHeader>
                            <CardContent className="p-0">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr><th className="px-5 py-3">Category</th><th className="px-5 py-3 text-right">Count</th><th className="px-5 py-3 text-right">Total</th></tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.by_category || []).map((r, i) => (
                                            <tr key={i}><td className="px-5 py-3">{r.label}</td><td className="px-5 py-3 text-right">{r.count}</td><td className="px-5 py-3 text-right font-bold">{formatMwk(r.total)}</td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader><CardTitle>Weekly Breakdown</CardTitle></CardHeader>
                            <CardContent className="p-0">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr><th className="px-5 py-3">Week</th><th className="px-5 py-3 text-right">Church</th><th className="px-5 py-3 text-right">Sunday School</th><th className="px-5 py-3 text-right">Total</th></tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.by_week || []).map((r, i) => (
                                            <tr key={i}><td className="px-5 py-3">{r.week_label}</td><td className="px-5 py-3 text-right">{formatMwk(r.church_service)}</td><td className="px-5 py-3 text-right">{formatMwk(r.sunday_school)}</td><td className="px-5 py-3 text-right font-bold">{formatMwk(r.total)}</td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            </CardContent>
                        </Card>
                    </div>
                </>
            )}

            {/* ============ PLEDGES ============ */}
            {reportType === 'pledges' && (
                <>
                    <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard title="Combined Target" value={formatMwk(reportData.totals?.target)} tone="slate" />
                        <StatCard title="Total Pledged" value={formatMwk(reportData.totals?.pledged)} subtitle="Committed by members" tone="blue" />
                        <StatCard title="Total Collected" value={formatMwk(reportData.totals?.collected)} subtitle="Payments received" tone="blue" />
                        <StatCard title="Fund Balances" value={formatMwk(reportData.totals?.fund_balance)} subtitle="Unspent campaign funds" tone="blue" />
                    </div>
                    <Card className="mb-6">
                        <CardHeader>
                            <CardTitle>Target vs Collected per Campaign</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <FinancialChart
                                data={pledgeChartData}
                                mode="bar"
                                series={[
                                    { key: 'target', label: 'Target', color: '#94a3b8' },
                                    { key: 'collected', label: 'Collected', color: '#2563eb' },
                                ]}
                            />
                        </CardContent>
                    </Card>
                    <Card className="mb-6">
                        <CardHeader><CardTitle>Campaign Progress</CardTitle></CardHeader>
                        <CardContent className="p-0">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr><th className="px-5 py-3">Campaign</th><th className="px-5 py-3">Due</th><th className="px-5 py-3 text-right">Target</th><th className="px-5 py-3 text-right">Pledged</th><th className="px-5 py-3 text-right">Collected</th><th className="px-5 py-3 text-right">Balance</th><th className="px-5 py-3 text-right">%</th></tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.campaigns || []).map((c) => (
                                            <tr key={c.id}>
                                                <td className="px-5 py-3 font-semibold">{c.name} {c.is_overdue && <Badge variant="rose">Overdue</Badge>}</td>
                                                <td className="px-5 py-3 text-xs">{c.due_on}</td>
                                                <td className="px-5 py-3 text-right">{formatMwk(c.target)}</td>
                                                <td className="px-5 py-3 text-right">{formatMwk(c.pledged)}</td>
                                                <td className="px-5 py-3 text-right text-blue-700">{formatMwk(c.collected)}</td>
                                                <td className="px-5 py-3 text-right font-bold">{formatMwk(c.fund_balance)}</td>
                                                <td className="px-5 py-3 text-right">{c.pct}%</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>
                    {(reportData.overdue_commitments || []).length > 0 && (
                        <Card>
                            <CardHeader><CardTitle>Overdue Member Commitments</CardTitle></CardHeader>
                            <CardContent className="p-0">
                                <div className="overflow-x-auto">
                                    <table className="w-full text-left text-sm">
                                        <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                            <tr><th className="px-5 py-3">Member</th><th className="px-5 py-3">Phone</th><th className="px-5 py-3">Campaign</th><th className="px-5 py-3 text-right">Pledged</th><th className="px-5 py-3 text-right">Paid</th><th className="px-5 py-3 text-right">Outstanding</th></tr>
                                        </thead>
                                        <tbody className="divide-y divide-slate-100">
                                            {reportData.overdue_commitments.map((m, i) => (
                                                <tr key={i}>
                                                    <td className="px-5 py-3 font-semibold">{m.member}</td>
                                                    <td className="px-5 py-3 text-xs">{m.phone}</td>
                                                    <td className="px-5 py-3">{m.campaign}</td>
                                                    <td className="px-5 py-3 text-right">{formatMwk(m.pledged)}</td>
                                                    <td className="px-5 py-3 text-right">{formatMwk(m.paid)}</td>
                                                    <td className="px-5 py-3 text-right font-bold text-rose-600">{formatMwk(m.outstanding)}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </CardContent>
                        </Card>
                    )}
                </>
            )}

            {/* ============ EXPENSES ============ */}
            {reportType === 'expenses' && (
                <>
                    <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard title="Total Approved" value={formatMwk(reportData.total)} subtitle="For selected period" tone="rose" />
                        <StatCard title="Expense Entries" value={(reportData.entries || []).length} tone="slate" />
                        <StatCard title="Funds Used" value={(reportData.by_fund || []).length} tone="slate" />
                        <StatCard title="Categories" value={(reportData.by_category || []).length} tone="slate" />
                    </div>
                    <Card className="mb-6">
                        <CardHeader>
                            <CardTitle>Spending by Category</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <FinancialChart
                                data={expenseChartData}
                                mode="bar"
                                series={[{ key: 'total', label: 'Total Spent', color: '#f43f5e' }]}
                            />
                        </CardContent>
                    </Card>
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardHeader><CardTitle>By Fund</CardTitle></CardHeader>
                            <CardContent className="p-0">
                                <table className="w-full text-sm">
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.by_fund || []).map((r, i) => (
                                            <tr key={i}><td className="px-5 py-3">{r.name} ({r.count})</td><td className="px-5 py-3 text-right font-bold">{formatMwk(r.total)}</td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader><CardTitle>By Category</CardTitle></CardHeader>
                            <CardContent className="p-0">
                                <table className="w-full text-sm">
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.by_category || []).map((r, i) => (
                                            <tr key={i}><td className="px-5 py-3">{r.name} ({r.count})</td><td className="px-5 py-3 text-right font-bold">{formatMwk(r.total)}</td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            </CardContent>
                        </Card>
                    </div>
                    <Card>
                        <CardHeader><CardTitle>Approved Expense Register</CardTitle></CardHeader>
                        <CardContent className="p-0">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr><th className="px-5 py-3">Date</th><th className="px-5 py-3">Description</th><th className="px-5 py-3">Fund</th><th className="px-5 py-3">Supplier</th><th className="px-5 py-3 text-right">Amount</th></tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.entries || []).map((e) => (
                                            <tr key={e.id}>
                                                <td className="px-5 py-3">{formatDate(e.expense_date)}</td>
                                                <td className="px-5 py-3 font-medium">{e.description}</td>
                                                <td className="px-5 py-3 text-xs">{e.fund?.name}</td>
                                                <td className="px-5 py-3 text-xs">{e.supplier || '—'}</td>
                                                <td className="px-5 py-3 text-right font-bold">{formatMwk(e.amount)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>
                </>
            )}

            {/* ============ ASSETS ============ */}
            {reportType === 'assets' && (
                <>
                    <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard title="Active Assets" value={reportData.totals?.count ?? 0} subtitle="Registered items" tone="slate" />
                        <StatCard title="Total Units" value={reportData.totals?.quantity ?? 0} tone="blue" />
                        <StatCard title="Purchase Value" value={formatMwk(reportData.totals?.purchase_value)} tone="blue" />
                        <StatCard title="Open Repairs" value={reportData.totals?.open_repairs ?? 0} tone="amber" />
                    </div>
                    <Card className="mb-6">
                        <CardHeader>
                            <CardTitle>Assets by Condition</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <FinancialChart
                                data={assetChartData}
                                mode="bar"
                                series={[{ key: 'count', label: 'Assets', color: '#2563eb' }]}
                            />
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader><CardTitle>Asset Register</CardTitle></CardHeader>
                        <CardContent className="p-0">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr><th className="px-5 py-3">Tag</th><th className="px-5 py-3">Asset</th><th className="px-5 py-3">Condition</th><th className="px-5 py-3">Custodian</th><th className="px-5 py-3 text-right">Qty</th><th className="px-5 py-3 text-right">Cost</th></tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.items || []).map((item) => (
                                            <tr key={item.id}>
                                                <td className="px-5 py-3 font-mono text-xs">{item.tag}</td>
                                                <td className="px-5 py-3 font-semibold">{item.name}</td>
                                                <td className="px-5 py-3">{item.condition}</td>
                                                <td className="px-5 py-3 text-xs">{item.custodian?.name || 'Unassigned'}</td>
                                                <td className="px-5 py-3 text-right">{item.quantity}</td>
                                                <td className="px-5 py-3 text-right">{item.purchase_cost ? formatMwk(item.purchase_cost) : '—'}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>
                    {reportData.latest_stocktake && (
                        <Card className="mt-6">
                            <CardHeader><CardTitle>Latest Stock-Take</CardTitle></CardHeader>
                            <CardContent className="text-sm text-slate-600">
                                <p>
                                    Conducted {formatDate(reportData.latest_stocktake.taken_on)} by{' '}
                                    <strong>{reportData.latest_stocktake.taken_by}</strong> ·{' '}
                                    {reportData.latest_stocktake.total_items} items checked
                                </p>
                            </CardContent>
                        </Card>
                    )}
                </>
            )}

            {/* ============ TITHING ============ */}
            {reportType === 'tithing' && (
                <>
                    <div className="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard title="Opening Balance" value={formatMwk(reportData.opening_balance)} subtitle="Tithe fund at period start" tone="slate" />
                        <StatCard title="Tithe Income" value={formatMwk(reportData.total_income)} subtitle="Received this period" tone="blue" />
                        <StatCard title="Tithe Expenses" value={formatMwk(reportData.total_expenses)} subtitle="Spent this period" tone="rose" />
                        <StatCard title="Closing Balance" value={formatMwk(reportData.closing_balance)} subtitle="Live fund balance" tone="purple" />
                    </div>
                    <Card className="mb-6">
                        <CardHeader>
                            <CardTitle>Monthly Tithe Income vs Expenses</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <FinancialChart
                                data={titheChartData}
                                mode="bar"
                                series={[
                                    { key: 'income', label: 'Tithe Income', color: '#2563eb' },
                                    { key: 'expenses', label: 'Tithe Expenses', color: '#f43f5e' },
                                ]}
                            />
                        </CardContent>
                    </Card>
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardHeader><CardTitle>Tithe Income</CardTitle></CardHeader>
                            <CardContent className="p-0">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr><th className="px-5 py-3">Date</th><th className="px-5 py-3">Member</th><th className="px-5 py-3 text-right">Amount</th></tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.tithes || []).map((t) => (
                                            <tr key={t.id}><td className="px-5 py-3">{formatDate(t.received_on)}</td><td className="px-5 py-3">{t.member?.name || 'Confidential'}</td><td className="px-5 py-3 text-right font-bold">{formatMwk(t.amount)}</td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader><CardTitle>Tithe Expenses</CardTitle></CardHeader>
                            <CardContent className="p-0">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                        <tr><th className="px-5 py-3">Date</th><th className="px-5 py-3">Description</th><th className="px-5 py-3 text-right">Amount</th></tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100">
                                        {(reportData.expenses || []).map((e) => (
                                            <tr key={e.id}><td className="px-5 py-3">{formatDate(e.expense_date)}</td><td className="px-5 py-3">{e.description}</td><td className="px-5 py-3 text-right font-bold text-rose-600">{formatMwk(e.amount)}</td></tr>
                                        ))}
                                    </tbody>
                                </table>
                            </CardContent>
                        </Card>
                    </div>
                </>
            )}
        </AppLayout>
    );
}
