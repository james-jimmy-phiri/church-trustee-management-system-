<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BackupController extends Controller
{
    public function index(Request $request, BackupService $backups): Response
    {
        abort_unless($request->user()?->can('system.config'), 403);

        return Inertia::render('System/Backups', [
            'backups' => $backups->listBackups()->map(fn ($b) => [
                'disk' => $b['disk'],
                'filename' => $b['filename'],
                'path' => $b['path'],
                'size' => $b['size'],
                'created_at' => $b['modified_at']->format('d M Y, H:i:s'),
            ]),
            'configuredDisks' => $backups->configuredDisks(),
        ]);
    }

    public function store(Request $request, BackupService $backups): RedirectResponse
    {
        abort_unless($request->user()?->can('system.config'), 403);
        $result = $backups->createEncryptedBackup();

        return back()->with('success', "Encrypted backup created on [{$result['disk']}]: {$result['filename']}");
    }

    public function clean(Request $request, BackupService $backups): RedirectResponse
    {
        abort_unless($request->user()?->can('system.config'), 403);
        $backups->cleanOldBackups();

        return back()->with('success', 'Old backup cleanup completed.');
    }

    public function verify(Request $request, BackupService $backups): RedirectResponse
    {
        abort_unless($request->user()?->can('system.config'), 403);

        $data = $request->validate([
            'disk' => ['required', 'string'],
            'path' => ['required', 'string'],
        ]);

        $ok = $backups->verifyBackup($data['disk'], $data['path']);

        return $ok
            ? back()->with('success', 'Backup decrypted and validated cleanly.')
            : back()->with('error', 'Backup verification failed.');
    }

    public function download(Request $request, BackupService $backups)
    {
        abort_unless($request->user()?->can('system.config'), 403);

        $disk = $request->string('disk')->toString();
        $path = $request->string('path')->toString();

        $match = $backups->listBackups()->first(fn ($b) => $b['disk'] === $disk && $b['path'] === $path);
        abort_unless($match !== null, 404);

        return Storage::disk($disk)->download($path, $match['filename']);
    }
}
