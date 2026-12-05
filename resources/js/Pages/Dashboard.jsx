import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    BarChart2,
    Building2,
    CheckCircle2,
    DatabaseBackup,
    Flag,
    GraduationCap,
    LineChart,
    Plus,
    Receipt,
    Server,
    Wallet,
    Wrench,
} from 'lucide-react';
import { useState } from 'react';
import AppLayout from '../Layouts/AppLayout';
import { FinancialChart } from '../Components/charts/FinancialChart';
import { Badge } from '../Components/ui/Badge';
import { Button } from '../Components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '../Components/ui/Card';
import { StatCard } from '../Components/ui/StatCard';
import { can, formatDate, formatMwk } from '../lib/format';

function SegmentedToggle({ options, value, onChange }) {
    return (
        <div className="inline-flex rounded-lg border border-slate-200 bg-slate-100/80 p-0.5">
            {options.map((opt) => (
                <button
                    key={opt.value}
                    type="button"
                    onClick={() => onChange(opt.value)}
                    className={`inline-flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-medium transition cursor-pointer ${
                        value === opt.value
                            ? 'bg-white text-slate-900 shadow-xs'
                            : 'text-slate-500 hover:text-slate-800'
                    }`}
                >
                    {opt.icon && <opt.icon className="h-3.5 w-3.5" />}
                    {opt.label}
                </button>
            ))}
        </div>
    );
}

export default function Dashboard({
    mode,
    kpis = {},
    charts = {},
    funds = [],
    recentOfferings = [],
    recentExpenses = [],
    alerts = {},
    systemStats = {},
    recentActivities = [],
}) {
    const { auth } = usePage().props;
    const user = auth?.user;

    const [offeringPeriod, setOfferingPeriod] = useState('weekly');
    const [offeringChartMode, setOfferingChartMode] = useState('bar');
    const [expensePeriod, setExpensePeriod] = useState('monthly');
    const [expenseChartMode, setExpenseChartMode] = useState('bar');

    if (mode === 'system') {
        return (
            <AppLayout title="System Health Console" subtitle="Technical administration & audit monitoring">
                <Head title="System Console" />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        title="Failed Jobs"
                        value={systemStats.failed_jobs ?? 0}
                        subtitle={systemStats.failed_jobs > 0 ? 'Attention required' : 'All queues healthy'}
                        icon={AlertTriangle}
                        tone={systemStats.failed_jobs > 0 ? 'rose' : 'blue'}
                    />
                    <StatCard
                        title="Queued Jobs"
                        value={systemStats.queued_jobs ?? 0}
                        subtitle="Pending background tasks"
                        icon={Server}
                        tone="blue"
                    />
                    <StatCard
                        title="Encrypted Backups"
                        value={systemStats.backup_count ?? 0}
                        subtitle={`Latest: ${systemStats.latest_backup}`}
                        icon={DatabaseBackup}
                        tone="blue"
                    />
                    <StatCard
                        title="Environment"
                        value={String(systemStats.app_env || 'local').toUpperCase()}
                        subtitle="System runtime"
                        icon={CheckCircle2}
                        tone="slate"
                    />
                </div>

                <Card className="mt-6">
                    <CardHeader>
                        <div>
                            <CardTitle>Recent Audit Events</CardTitle>
                            <CardDescription>Financial amounts &amp; tithing records remain strictly private</CardDescription>
                        </div>
                        {can(user, 'audit.view') && (
                            <Link href="/audit-log">
                                <Button variant="outline" size="sm">View Full Audit Log</Button>
                            </Link>
                        )}
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="px-5 py-3">User</th>
                                        <th className="px-5 py-3">Action</th>
                                        <th className="px-5 py-3">Record</th>
                                        <th className="px-5 py-3">When</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {recentActivities.map((act) => (
                                        <tr key={act.id} className="hover:bg-slate-50/60">
                                            <td className="px-5 py-3 font-medium text-slate-900">{act.user}</td>
                                            <td className="px-5 py-3 text-slate-700">{act.description}</td>
                                            <td className="px-5 py-3 text-slate-500">{act.subject_type || '—'}</td>
                                            <td className="px-5 py-3 text-slate-500">{act.created_at}</td>
                                        </tr>
                                    ))}
                                    {recentActivities.length === 0 && (
                                        <tr>
                                            <td colSpan={4} className="px-5 py-8 text-center text-slate-500">
                                                No audit entries recorded yet.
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

    const offeringsData = charts.offerings?.[offeringPeriod] || [];
    const expensesData = charts.expenses?.[expensePeriod] || [];
    const offeringsPeriodTotal = offeringsData.reduce((sum, item) => sum + Number(item.total || 0), 0);
    const expensesPeriodTotal = expensesData.reduce((sum, item) => sum + Number(item.amount || 0), 0);

    const hasAlerts =
        (alerts.overdue_campaigns || 0) > 0 ||
        (alerts.open_repairs || 0) > 0 ||
        (alerts.pending_expenses || 0) > 0;

    const expenseBadgeVariant = (status) => {
        if (status === 'approved') return 'blue';
        if (status === 'rejected' || status === 'voided') return 'rose';
        if (status === 'pending_override') return 'amber';
        return 'blue';
    };

    return (
        <AppLayout
            title="Trustees Dashboard"
            subtitle={`Financial overview & live fund ledger · ${kpis.month_label || ''}`}
            actions={
                <div className="hidden items-center gap-2 sm:flex">
                    {can(user, 'offerings.create') && (
                        <Link href="/offerings">
                            <Button size="sm">
                                <Plus className="h-4 w-4" />
                                Record Offering
                            </Button>
                        </Link>
                    )}
                    {can(user, 'expenses.create') && (
                        <Link href="/expenses">
                            <Button variant="outline" size="sm">
                                <Receipt className="h-4 w-4" />
                                Record Expense
                            </Button>
                        </Link>
                    )}
                </div>
            }
        >
            <Head title="Dashboard" />

            {/* Subtle Attention Strip */}
            {hasAlerts && (
                <div className="mb-5 flex flex-wrap gap-2.5">
                    {alerts.pending_expenses > 0 && (
                        <Link
                            href="/expenses"
                            className="inline-flex items-center gap-2 rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-medium text-sky-800 transition hover:bg-sky-100/70"
                        >
                            <Receipt className="h-3.5 w-3.5 text-sky-600" />
                            {alerts.pending_expenses} expense(s) awaiting approval
                        </Link>
                    )}
                    {alerts.overdue_campaigns > 0 && (
                        <Link
                            href="/pledges"
                            className="inline-flex items-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-800 transition hover:bg-rose-100/70"
                        >
                            <Flag className="h-3.5 w-3.5 text-rose-600" />
                            {alerts.overdue_campaigns} overdue pledge campaign(s)
                        </Link>
                    )}
                    {alerts.open_repairs > 0 && (
                        <Link
                            href="/inventory"
                            className="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            <Wrench className="h-3.5 w-3.5 text-slate-500" />
                            {alerts.open_repairs} open asset repair(s)
                        </Link>
                    )}
                </div>
            )}

            {/* 4 Core Trustee KPI Cards */}
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {/* Total Offering Balance (Primary Focal Card) */}
                <div className="rounded-xl border border-slate-900 bg-slate-900 p-5 text-white shadow-sm">
                    <div className="flex items-start justify-between gap-2">
                        <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-300">
                            Total Offering Balance
                        </p>
                        <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-500/20 text-blue-400">
                            <Wallet className="h-4 w-4" />
                        </div>
                    </div>
                    <p className="mt-3 text-2xl font-bold tracking-tight tabular-nums text-white">
                        {formatMwk(kpis.total_offering_balance)}
                    </p>
                    <p className="mt-1.5 text-xs text-slate-400">
                        Church Service + Sunday School
                    </p>
                </div>

                {/* Church Service Funds Balance */}
                <div className="rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs">
                    <div className="flex items-start justify-between gap-2">
                        <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Church Service Funds
                        </p>
                        <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                            <Building2 className="h-4 w-4" />
                        </div>
                    </div>
                    <p className="mt-3 text-2xl font-bold tracking-tight tabular-nums text-slate-900">
                        {formatMwk(kpis.church_service_balance)}
                    </p>
                    <p className="mt-1.5 text-xs text-slate-500">
                        General church offerings
                    </p>
                </div>

                {/* Sunday School Funds Balance */}
                <div className="rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs">
                    <div className="flex items-start justify-between gap-2">
                        <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Sunday School Balance
                        </p>
                        <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                            <GraduationCap className="h-4 w-4" />
                        </div>
                    </div>
                    <p className="mt-3 text-2xl font-bold tracking-tight tabular-nums text-slate-900">
                        {formatMwk(kpis.sunday_school_balance)}
                    </p>
                    <p className="mt-1.5 text-xs text-slate-500">
                        Kids, Teenagers &amp; Adults
                    </p>
                </div>

                {/* Active / Ongoing Pledges */}
                <Link
                    href="/pledges"
                    className="group rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs transition hover:border-blue-300"
                >
                    <div className="flex items-start justify-between gap-2">
                        <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Active Pledges
                        </p>
                        <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-50 text-violet-600">
                            <Flag className="h-4 w-4" />
                        </div>
                    </div>
                    <p className="mt-3 text-2xl font-bold tracking-tight tabular-nums text-slate-900">
                        {kpis.active_pledges_count ?? 0}
                    </p>
                    <p className="mt-1.5 truncate text-xs text-slate-500 group-hover:text-blue-700">
                        Target: {formatMwk(kpis.active_pledges_target)}
                    </p>
                </Link>

            </div>

            {/* Interactive Charts Row */}
            <div className="mt-6 grid gap-6 lg:grid-cols-12">
                <Card className="lg:col-span-7">
                    <CardHeader>
                        <div>
                            <CardTitle>Offerings Trend</CardTitle>
                            <CardDescription>
                                {offeringPeriod === 'weekly' ? 'Last 8 weeks' : 'Last 6 months'} · Period total:{' '}
                                <span className="font-semibold tabular-nums text-slate-800">{formatMwk(offeringsPeriodTotal)}</span>
                            </CardDescription>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <SegmentedToggle
                                value={offeringPeriod}
                                onChange={setOfferingPeriod}
                                options={[
                                    { value: 'weekly', label: 'Weekly' },
                                    { value: 'monthly', label: 'Monthly' },
                                ]}
                            />
                            <SegmentedToggle
                                value={offeringChartMode}
                                onChange={setOfferingChartMode}
                                options={[
                                    { value: 'bar', label: 'Bar', icon: BarChart2 },
                                    { value: 'line', label: 'Line', icon: LineChart },
                                ]}
                            />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <FinancialChart
                            data={offeringsData}
                            mode={offeringChartMode}
                            series={[
                                { key: 'church_service', label: 'Church Service', color: '#2563eb' },
                                { key: 'sunday_school', label: 'Sunday School', color: '#38bdf8' },
                            ]}
                        />
                    </CardContent>
                </Card>

                <Card className="lg:col-span-5">
                    <CardHeader>
                        <div>
                            <CardTitle>Expenses Overview</CardTitle>
                            <CardDescription>
                                {expensePeriod === 'weekly' ? 'Last 8 weeks' : 'Last 6 months'} · Total:{' '}
                                <span className="font-semibold tabular-nums text-rose-600">{formatMwk(expensesPeriodTotal)}</span>
                            </CardDescription>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <SegmentedToggle
                                value={expensePeriod}
                                onChange={setExpensePeriod}
                                options={[
                                    { value: 'weekly', label: 'Weekly' },
                                    { value: 'monthly', label: 'Monthly' },
                                ]}
                            />
                            <SegmentedToggle
                                value={expenseChartMode}
                                onChange={setExpenseChartMode}
                                options={[
                                    { value: 'bar', label: 'Bar', icon: BarChart2 },
                                    { value: 'line', label: 'Line', icon: LineChart },
                                ]}
                            />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <FinancialChart
                            data={expensesData}
                            mode={expenseChartMode}
                            series={[
                                { key: 'amount', label: 'Approved Expenses', color: '#E11D48' },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>

            {/* Main Table: Recent Offerings + Maintained Fund Balances Table */}
            <div className="mt-6 grid gap-6 lg:grid-cols-12">
                <Card className="lg:col-span-8">
                    <CardHeader>
                        <div>
                            <CardTitle>Recent Recorded Offerings</CardTitle>
                            <CardDescription>Latest Church Service and Sunday School collections</CardDescription>
                        </div>
                        <Link href="/offerings" className="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700">
                            View all <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th className="px-5 py-3">Date</th>
                                        <th className="px-5 py-3">Service / Class</th>
                                        <th className="px-5 py-3">Description</th>
                                        <th className="px-5 py-3 text-right">Total Amount</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {recentOfferings.map((o) => (
                                        <tr key={o.id} className="hover:bg-slate-50/70">
                                            <td className="whitespace-nowrap px-5 py-3">
                                                <p className="font-medium text-slate-900">{formatDate(o.service_date)}</p>
                                                <p className="text-xs text-slate-400">{o.day_of_week}</p>
                                            </td>
                                            <td className="px-5 py-3">
                                                <Badge variant={o.type === 'sunday_school' ? 'blue' : 'blue'}>
                                                    {o.category_label}
                                                </Badge>
                                            </td>
                                            <td className="px-5 py-3 text-xs text-slate-500">
                                                {o.description || '—'}
                                            </td>
                                            <td className="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums text-slate-900">
                                                {formatMwk(o.amount)}
                                            </td>
                                        </tr>
                                    ))}
                                    {recentOfferings.length === 0 && (
                                        <tr>
                                            <td colSpan={4} className="px-5 py-10 text-center text-sm text-slate-500">
                                                No offerings recorded yet.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                {/* Maintained Fund Balances Table */}
                <Card className="lg:col-span-4">
                    <CardHeader>
                        <div>
                            <CardTitle>Fund Balances</CardTitle>
                            <CardDescription>Live ledger position by fund</CardDescription>
                        </div>
                        {can(user, 'funds.view') && (
                            <Link href="/funds" className="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700">
                                All <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                        )}
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th className="px-5 py-3">Fund</th>
                                        <th className="px-5 py-3 text-right">Balance</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {funds.map((fund) => (
                                        <tr key={fund.id} className="hover:bg-slate-50/70">
                                            <td className="px-5 py-3">
                                                <Link href={`/funds/${fund.id}`} className="font-semibold text-slate-900 hover:text-blue-700">
                                                    {fund.name}
                                                </Link>
                                                <p className="text-xs text-slate-400">
                                                    {fund.type}{fund.is_restricted ? ' · Restricted' : ''}
                                                </p>
                                            </td>
                                            <td className={`whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums ${fund.balance < 0 ? 'text-rose-600' : 'text-blue-700'}`}>
                                                {formatMwk(fund.balance)}
                                            </td>
                                        </tr>
                                    ))}
                                    {funds.length === 0 && (
                                        <tr>
                                            <td colSpan={2} className="px-5 py-8 text-center text-sm text-slate-500">
                                                No active funds found.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>

            {/* Recent Top Recorded Expenses Table */}
            <Card className="mt-6">
                <CardHeader>
                    <div>
                        <CardTitle>Recent Recorded Expenses</CardTitle>
                        <CardDescription>Latest expenses across church funds with approval status</CardDescription>
                    </div>
                    <Link href="/expenses" className="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700">
                        View all <ArrowRight className="h-3.5 w-3.5" />
                    </Link>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Date</th>
                                    <th className="px-5 py-3">Description</th>
                                    <th className="px-5 py-3">Category</th>
                                    <th className="px-5 py-3">Source Fund</th>
                                    <th className="px-5 py-3">Status</th>
                                    <th className="px-5 py-3 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {recentExpenses.map((e) => (
                                    <tr key={e.id} className="hover:bg-slate-50/70">
                                        <td className="whitespace-nowrap px-5 py-3 text-slate-600">{formatDate(e.expense_date)}</td>
                                        <td className="px-5 py-3">
                                            <p className="font-semibold text-slate-900">{e.description}</p>
                                            {e.supplier && <p className="text-xs text-slate-400">Supplier: {e.supplier}</p>}
                                        </td>
                                        <td className="px-5 py-3 text-xs text-slate-600">{e.category_name}</td>
                                        <td className="px-5 py-3 text-xs font-medium text-slate-700">{e.fund_name}</td>
                                        <td className="px-5 py-3">
                                            <Badge variant={expenseBadgeVariant(e.status)}>{e.status_label}</Badge>
                                        </td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums text-rose-600">
                                            {formatMwk(e.amount)}
                                        </td>
                                    </tr>
                                ))}
                                {recentExpenses.length === 0 && (
                                    <tr>
                                        <td colSpan={6} className="px-5 py-10 text-center text-sm text-slate-500">
                                            No expenses recorded yet.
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
