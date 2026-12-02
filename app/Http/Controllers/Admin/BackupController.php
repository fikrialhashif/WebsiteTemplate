<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\CreateBackupJob;
use App\Models\Backup;
use App\Services\BackupKeyManager;
use App\Services\BackupService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BackupController extends Controller
{
    public function index(): View
    {
        $keyPath = app(BackupKeyManager::class)->path();
        $fingerprint = null;

        if (is_file($keyPath)) {
            try {
                $fingerprint = app(BackupKeyManager::class)->fingerprint();
            } catch (Throwable) {
                $fingerprint = null;
            }
        }

        return view('admin.backups.index', [
            'backups' => Backup::query()->with('creator')->latest()->paginate(15),
            'fingerprint' => $fingerprint,
        ]);
    }

    public function store(Request $request, BackupService $backups): RedirectResponse
    {
        $backup = $backups->createPending('manual', $request->user());
        CreateBackupJob::dispatch($backup->id);

        return redirect()
            ->route('admin.backups.show', $backup)
            ->with('status', __('Backup dikirim ke antrean.'));
    }

    public function show(Backup $backup): View
    {
        return view('admin.backups.show', [
            'backup' => $backup->load('creator'),
        ]);
    }

    public function download(Request $request, Backup $backup): StreamedResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        abort_unless($backup->status === 'success', 404);

        $disk = Storage::disk($backup->disk);
        abort_unless($disk->exists($backup->filename), 404);

        Audit::log('backup.downloaded', [
            'backup_id' => $backup->id,
            'filename' => $backup->filename,
            'database_name' => $backup->database_name,
            'size' => $backup->size,
        ], $request->user(), $request);

        return $disk->download($backup->filename, $backup->filename, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }
}
