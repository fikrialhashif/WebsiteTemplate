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
            'file' => ['required', 'file', 'max:'.(int) config('uploads.max_kb')],
        ]);

        try {
            $uploads->store($request->file('file'));
        } catch (RuntimeException) {
            return back()->withErrors(['file' => __('Berkas gagal dienkripsi dan disimpan.')]);
        }

        return redirect()->route('admin.files.index')->with('status', __('Berkas dienkripsi dan disimpan.'));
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
            ->download($temporary, str_replace(['/', '\\'], '-', $file->original_name), ['X-Content-Type-Options' => 'nosniff'])
            ->deleteFileAfterSend(true);

        // BinaryFileResponse bawaan bersifat public; isi hasil dekripsi tidak boleh disimpan cache bersama.
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    public function destroy(UploadedFile $file, UploadService $uploads): RedirectResponse
    {
        $uploads->delete($file);

        return redirect()->route('admin.files.index')->with('status', __('Berkas dihapus.'));
    }
}
