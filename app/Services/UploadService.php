<?php

namespace App\Services;

use App\Models\UploadedFile as UploadedFileRecord;
use App\Support\Audit;
use Illuminate\Http\UploadedFile as PendingUpload;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UploadService
{
    public function __construct(private readonly FileEncryptionService $encryption) {}

    public function store(PendingUpload $upload): UploadedFileRecord
    {
        if (! $upload->isValid()) {
            throw new RuntimeException('File upload tidak valid.');
        }

        $sourcePath = $upload->getRealPath();

        if ($sourcePath === false) {
            throw new RuntimeException('File upload tidak ditemukan.');
        }

        $disk = Storage::disk(config('uploads.disk'));
        $directory = trim(config('uploads.directory'), '/');
        $storedName = bin2hex(random_bytes(16)).'.fenc';
        $path = $directory.'/'.$storedName;

        $disk->makeDirectory($directory);

        $metadata = $this->encryption->encryptFile($sourcePath, $disk->path($path));

        try {
            $file = UploadedFileRecord::query()->create([
                'original_name' => $upload->getClientOriginalName(),
                'stored_name' => $storedName,
                'key_id' => $metadata['key_id'],
                'mime' => $upload->getMimeType() ?: $upload->getClientMimeType(),
                'size' => $metadata['size'],
                'content_hmac' => $metadata['content_hmac'],
                'chunk_count' => $metadata['chunk_count'],
                'status' => 'active',
            ]);
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }

        Audit::log('upload.stored', [
            'uploaded_file_id' => $file->id,
            'key_id' => $file->key_id,
            'size' => $file->size,
        ]);

        return $file;
    }

    public function decrypt(UploadedFileRecord $file, string $destinationPath): void
    {
        $disk = Storage::disk(config('uploads.disk'));
        $path = trim(config('uploads.directory'), '/').'/'.$file->stored_name;

        if (! $disk->exists($path)) {
            throw new RuntimeException('File upload tidak ditemukan.');
        }

        File::ensureDirectoryExists(dirname($destinationPath));

        $this->encryption->decryptFile(
            $disk->path($path),
            $destinationPath,
            $file->key_id,
            $file->content_hmac,
        );

        Audit::log('upload.downloaded', [
            'uploaded_file_id' => $file->id,
        ]);
    }

    public function delete(UploadedFileRecord $file): void
    {
        $disk = Storage::disk(config('uploads.disk'));
        $path = trim(config('uploads.directory'), '/').'/'.$file->stored_name;

        $disk->delete($path);
        $file->delete();

        Audit::log('upload.deleted', [
            'uploaded_file_id' => $file->id,
        ]);
    }
}
