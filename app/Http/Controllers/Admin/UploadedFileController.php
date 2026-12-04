<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UploadedFile;
use App\Services\UploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Mime\MimeTypes;

class UploadedFileController extends Controller
{
    public function index(): View
    {
        return view('admin.files.index', [
            'files' => UploadedFile::query()->latest('id')->paginate(10),
        ]);
    }

    public function store(Request $request, UploadService $uploads): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', 'file', 'max:'.(int) config('uploads.max_kb')],
        ]);

        $stored = 0;

        try {
            foreach ($request->file('files') as $file) {
                $uploads->store($file);
                $stored++;
            }
        } catch (RuntimeException) {
            return back()->withErrors(['files' => __('Berkas gagal dienkripsi dan disimpan.').($stored > 0 ? ' '.__(':count berkas sebelumnya sudah tersimpan.', ['count' => $stored]) : '')]);
        }

        return redirect()->route('admin.files.index')->with('status', $stored === 1
            ? __('Berkas dienkripsi dan disimpan.')
            : __(':count berkas dienkripsi dan disimpan.', ['count' => $stored]));
    }

    public function download(UploadedFile $file, UploadService $uploads): BinaryFileResponse|RedirectResponse
    {
        $directory = (string) config('uploads.tmp_path');
        File::ensureDirectoryExists($directory, 0700);
        $temporary = $directory.DIRECTORY_SEPARATOR.'download-'.bin2hex(random_bytes(8));

        try {
            $uploads->decrypt($file, $temporary);
        } catch (RuntimeException) {
            return back()->withErrors(['file' => __('Berkas tidak dapat didekripsi atau gagal diverifikasi.')]);
        }

        $response = response()
            ->download($temporary, $this->downloadName($file), ['X-Content-Type-Options' => 'nosniff'])
            ->deleteFileAfterSend(true);

        // BinaryFileResponse bawaan bersifat public; isi hasil dekripsi tidak boleh disimpan cache bersama.
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    /**
     * Nama asli tidak disimpan; unduhan memakai nama netral dengan ekstensi dari tipe berkas.
     */
    private function downloadName(UploadedFile $file): string
    {
        $extension = MimeTypes::getDefault()->getExtensions((string) $file->mime)[0] ?? 'bin';

        return 'berkas-'.$file->id.'.'.$extension;
    }

    public function destroy(UploadedFile $file, UploadService $uploads): RedirectResponse
    {
        $uploads->delete($file);

        return redirect()->route('admin.files.index')->with('status', __('Berkas dihapus.'));
    }
}
