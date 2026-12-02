<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EnvBackup;
use App\Services\EnvBackupService;
use App\Services\EnvEditorService;
use App\Services\EnvFileService;
use App\Services\EnvReloadService;
use App\Support\EnvAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class EnvController extends Controller
{
    public function index(EnvEditorService $editor, EnvBackupService $backups): View
    {
        // Saat nonaktif tampilkan petunjuk aktivasi (tanpa data apa pun); semua aksi menulis tetap 404.
        if (! config('env_editor.enabled')) {
            return view('admin.env.disabled');
        }

        return view('admin.env.index', [
            'values' => $editor->values(),
            'hash' => app(EnvFileService::class)->hash(),
            'pending' => $editor->pendingSummary(),
            'locked' => app(EnvFileService::class)->lockedKeys(),
            'allowlist' => app(EnvFileService::class)->allowedKeys(),
            'secretKeys' => array_values(config('env_editor.secret', [])),
            'backups' => EnvBackup::query()->with('creator')->latest()->limit(10)->get(),
            'backupDirectory' => $backups->directory(),
            'environment' => app()->environment(),
        ]);
    }

    public function update(Request $request, EnvEditorService $editor): RedirectResponse
    {
        abort_unless((bool) config('env_editor.enabled'), 404);
        $this->requireProductionTwoFactor($request);

        $validator = Validator::make($request->all(), [
            'expected_hash' => ['required', 'string', 'size:64'],
            'values' => ['nullable', 'array'],
            'values.*' => ['nullable', 'string', 'max:10000'],
            'delete' => ['nullable', 'array'],
            'delete.*' => ['string'],
            'allow_empty_database' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.env.index')->withErrors($validator);
        }

        $validated = $validator->validated();

        try {
            $result = $editor->save(
                (array) ($validated['values'] ?? []),
                (string) $validated['expected_hash'],
                $request->user(),
                array_values((array) ($validated['delete'] ?? [])),
                (bool) ($validated['allow_empty_database'] ?? false),
            );
        } catch (Throwable $exception) {
            return redirect()->route('admin.env.index')->withErrors(['env' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.env.index')
            ->with('status', __('Perubahan .env disimpan. Konfirmasi dalam batas waktu.'))
            ->with('changed_keys', $result['changed_keys'])
            ->with('warnings', $result['warnings'])
            ->with('warning', $result['reload_warning']);
    }

    public function confirm(Request $request, EnvEditorService $editor): RedirectResponse
    {
        abort_unless((bool) config('env_editor.enabled'), 404);
        $this->requireProductionTwoFactor($request);

        try {
            $editor->confirm($request->user());
        } catch (Throwable $exception) {
            return redirect()->route('admin.env.index')->withErrors(['env' => $exception->getMessage()]);
        }

        return redirect()->route('admin.env.index')->with('status', __('Perubahan .env dikonfirmasi dan ditandai konfigurasi terakhir yang berfungsi.'));
    }

    public function rollback(Request $request, EnvEditorService $editor): RedirectResponse
    {
        abort_unless((bool) config('env_editor.enabled'), 404);
        $this->requireProductionTwoFactor($request);

        try {
            $editor->rollback($request->user());
        } catch (Throwable $exception) {
            return redirect()->route('admin.env.index')->withErrors(['env' => $exception->getMessage()]);
        }

        return redirect()->route('admin.env.index')->with('status', __('Perubahan .env dibatalkan.'));
    }

    public function restore(
        Request $request,
        EnvBackupService $backups,
        EnvFileService $env,
        EnvReloadService $reload,
        EnvAuditLogger $audit,
    ): RedirectResponse {
        abort_unless((bool) config('env_editor.enabled'), 404);
        $this->requireProductionTwoFactor($request);

        $validator = Validator::make($request->all(), [
            'filename' => ['required', 'string', 'max:255', Rule::exists('env_backups', 'filename')],
            'confirm_environment' => ['nullable', 'string'],
            'confirm_filename' => ['nullable', 'string'],
            'force_key_change' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.env.index')->withErrors($validator);
        }

        $validated = $validator->validated();
        $filename = (string) $validated['filename'];

        if (app()->environment('production')) {
            if (($validated['confirm_environment'] ?? null) !== app()->environment()
                || ($validated['confirm_filename'] ?? null) !== $filename) {
                return redirect()->route('admin.env.index')->withErrors([
                    'env' => 'Ketik nama environment dan nama file backup dengan tepat untuk restore production.',
                ]);
            }
        }

        try {
            $before = $env->values();
            $backups->create('pre-restore', $request->user()->id);
            $backups->restore($filename, (bool) ($validated['force_key_change'] ?? false));
            $result = $reload->reload();
            $after = $env->values();
            $changed = collect(array_keys($before + $after))
                ->filter(fn (string $key): bool => ($before[$key] ?? null) !== ($after[$key] ?? null))
                ->values()
                ->all();

            $audit->log('env.restored', [
                'filename' => $filename,
                'changed_keys' => $changed,
            ], $request->user()->id, database: true);
        } catch (Throwable $exception) {
            return redirect()->route('admin.env.index')->withErrors(['env' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.env.index')
            ->with('status', __('Cadangan .env dipulihkan.'))
            ->with('env_restore_changed_keys', $changed)
            ->with('warning', $result['warning']);
    }

    private function requireProductionTwoFactor(Request $request): void
    {
        if (app()->environment('production')) {
            abort_unless($request->user()?->two_factor_confirmed_at !== null, 403);
        }
    }
}
