import { Head, router } from '@inertiajs/react';
import { CheckCircle2, DatabaseBackup, Download, Trash2 } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';
import { Badge } from '../../Components/ui/Badge';
import { Button } from '../../Components/ui/Button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '../../Components/ui/Card';

export default function SystemBackups({ backups = [], configuredDisks = [] }) {
    return (
        <AppLayout
            title="Encrypted Daily Backups"
            subtitle="Powered by spatie/laravel-backup · AES-256 encrypted archives of MySQL & uploaded vouchers"
            actions={
                <div className="flex gap-2">
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => router.post('/backups/clean', {}, { preserveScroll: true })}
                    >
                        <Trash2 className="h-4 w-4" />
                        Clean Old
                    </Button>
                    <Button
                        size="sm"
                        onClick={() => router.post('/backups', {}, { preserveScroll: true })}
                    >
                        <DatabaseBackup className="h-4 w-4" />
                        Run Backup Now
                    </Button>
                </div>
            }
        >
            <Head title="Encrypted Backups" />

            <Card>
                <CardHeader>
                    <div>
                        <CardTitle>Backup Archives ({backups.length})</CardTitle>
                        <CardDescription>
                            Destination disks: <strong>{configuredDisks.join(', ')}</strong> · Scheduled daily at 02:00
                        </CardDescription>
                    </div>
                </CardHeader>
                <CardContent className="p-0">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-slate-100 bg-slate-50/70 text-xs uppercase text-slate-500">
                                <tr>
                                    <th className="px-5 py-3">Archive</th>
                                    <th className="px-5 py-3">Disk</th>
                                    <th className="px-5 py-3">Created At</th>
                                    <th className="px-5 py-3 text-right">Size</th>
                                    <th className="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {backups.map((b) => (
                                    <tr key={`${b.disk}-${b.path}`} className="hover:bg-slate-50/60">
                                        <td className="px-5 py-3 font-mono text-xs text-slate-800">{b.filename}</td>
                                        <td className="px-5 py-3"><Badge variant="slate">{b.disk}</Badge></td>
                                        <td className="px-5 py-3 text-xs text-slate-600">{b.created_at}</td>
                                        <td className="px-5 py-3 text-right font-medium">{(b.size / 1024).toFixed(1)} KB</td>
                                        <td className="whitespace-nowrap px-5 py-3 text-right">
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    size="xs"
                                                    variant="outline"
                                                    onClick={() => router.post('/backups/verify', { disk: b.disk, path: b.path }, { preserveScroll: true })}
                                                >
                                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                                    Verify
                                                </Button>
                                                <a href={`/backups/download?disk=${encodeURIComponent(b.disk)}&path=${encodeURIComponent(b.path)}`}>
                                                    <Button size="xs">
                                                        <Download className="h-3.5 w-3.5" />
                                                        Download
                                                    </Button>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                                {backups.length === 0 && (
                                    <tr>
                                        <td colSpan={5} className="px-5 py-10 text-center text-slate-500">
                                            No backups found yet. Click &ldquo;Run Backup Now&rdquo; to create an encrypted archive.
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
