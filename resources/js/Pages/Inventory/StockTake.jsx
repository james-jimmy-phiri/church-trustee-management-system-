import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ClipboardCheck } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardHeader, CardTitle } from '../../Components/ui/Card';
import { SelectInput } from '../../Components/ui/Input';
import { formatDate } from '../../lib/format';

export default function StockTake({ items = [], conditions = [], recentStocktakes = [] }) {
    const initialResults = {};
    items.forEach((i) => {
        initialResults[i.id] = i.condition;
    });

    const { data, setData, post, processing } = useForm({
        results: initialResults,
        notes: '',
    });

    function submit(e) {
        e.preventDefault();
        post('/stock-take');
    }

    return (
        <AppLayout
            title="Yearly Stock-Take"
            subtitle="Inspect active church assets and update their current condition"
            actions={
                <Link href="/inventory">
                    <Button variant="outline" size="sm">
                        <ArrowLeft className="h-4 w-4" />
                        Back to Inventory
                    </Button>
                </Link>
            }
        >
            <Head title="Yearly Stock-Take" />

            <form onSubmit={submit} className="space-y-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Physical Count Checklist ({items.length} items)</CardTitle>
                        <Button type="submit" size="sm" disabled={processing}>
                            <ClipboardCheck className="h-4 w-4" />
                            {processing ? 'Saving...' : 'Save Stock-Take'}
                        </Button>
                    </CardHeader>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                    <tr>
                                        <th className="px-5 py-3">Tag</th>
                                        <th className="px-5 py-3">Asset</th>
                                        <th className="px-5 py-3">Custodian</th>
                                        <th className="px-5 py-3">Condition Found</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {items.map((item) => (
                                        <tr key={item.id}>
                                            <td className="px-5 py-3 font-mono text-xs font-semibold text-blue-700">{item.tag}</td>
                                            <td className="px-5 py-3 font-medium text-slate-900">{item.name}</td>
                                            <td className="px-5 py-3 text-xs text-slate-500">{item.custodian_name}</td>
                                            <td className="px-5 py-3">
                                                <SelectInput
                                                    value={data.results[item.id] || item.condition}
                                                    onChange={(e) => setData('results', { ...data.results, [item.id]: e.target.value })}
                                                    className="w-44"
                                                >
                                                    {conditions.map((c) => <option key={c.value} value={c.value}>{c.label}</option>)}
                                                </SelectInput>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </form>

            {recentStocktakes.length > 0 && (
                <Card className="mt-6">
                    <CardHeader>
                        <CardTitle>Previous Stock-Takes</CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Date</th>
                                    <th className="px-5 py-3">Taken By</th>
                                    <th className="px-5 py-3 text-right">Checked</th>
                                    <th className="px-5 py-3 text-right">Missing</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {recentStocktakes.map((s) => (
                                    <tr key={s.id}>
                                        <td className="px-5 py-3">{formatDate(s.taken_on)}</td>
                                        <td className="px-5 py-3">{s.taken_by}</td>
                                        <td className="px-5 py-3 text-right">{s.total_items}</td>
                                        <td className="px-5 py-3 text-right font-semibold text-rose-600">{s.missing_count}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            )}
        </AppLayout>
    );
}
