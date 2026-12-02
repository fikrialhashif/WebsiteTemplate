<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\CreateBackupJob;
use App\Models\Backup;
use App\Services\BackupArchiveService;
use App\Services\BackupKeyManager;
use App\Services\BackupService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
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
            ->with('status', __('Cadangan dikirim ke antrean.'));
    }

    public function show(Backup $backup): View
    {
        return view('admin.backups.show', [
            'backup' => $backup->load('creator'),
        ]);
    }

    /**
     * Arsip di disk tetap terenkripsi; unduhan didekripsi dan dibuka ke file .sql sementara
     * yang dihapus setelah terkirim, sehingga bisa langsung diimpor (mis. phpMyAdmin / mysql).
     */
    public function download(Request $request, Backup $backup, BackupArchiveService $archives): BinaryFileResponse|RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        abort_unless($backup->status === 'success', 404);

        $disk = Storage::disk($backup->disk);
        abort_unless($disk->exists($backup->filename), 404);

        $directory = $disk->path('.tmp');
        File::ensureDirectoryExists($directory, 0700);
        $sqlPath = $directory.DIRECTORY_SEPARATOR.'download-'.bin2hex(random_bytes(8)).'.sql';

        try {
            $archives->extract($disk->path($backup->filename), $sqlPath, (string) $backup->key_id, (string) $backup->content_hmac);
        } catch (Throwable) {
            @unlink($sqlPath);

            return back()->withErrors(['backup' => __('Cadangan tidak dapat didekripsi atau gagal diverifikasi.')]);
        }

        Audit::log('backup.downloaded', [
            'backup_id' => $backup->id,
            'filename' => $backup->filename,
            'format' => 'sql',
            'database_name' => $backup->database_name,
            'size' => $backup->size,
        ], $request->user(), $request);

        $response = response()
            ->download($sqlPath, preg_replace('/\.sql\.gz\.enc$/', '.sql', $backup->filename), [
                'X-Content-Type-Options' => 'nosniff',
                'Content-Type' => 'application/sql',
            ])
            ->deleteFileAfterSend(true);

        // Isi hasil dekripsi tidak boleh disimpan cache bersama.
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
