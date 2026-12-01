<?php

namespace Tests\Feature;

use App\Models\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UploadedFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_file_names_are_encrypted_at_rest_and_decrypted_by_the_model(): void
    {
        $file = UploadedFile::query()->create([
            'original_name' => 'dokumen-rahasia.pdf',
            'stored_name' => 'random-name.enc',
            'key_id' => '0123456789abcdef',
            'mime' => 'application/pdf',
            'size' => 1024,
            'content_hmac' => str_repeat('a', 64),
            'chunk_count' => 2,
            'status' => 'active',
        ]);

        $raw = DB::table('uploaded_files')->where('id', $file->id)->first();

        $this->assertNotSame('dokumen-rahasia.pdf', $raw->original_name);
        $this->assertNotSame('random-name.enc', $raw->stored_name);
        $this->assertSame('dokumen-rahasia.pdf', $file->fresh()->original_name);
        $this->assertSame('random-name.enc', $file->fresh()->stored_name);
        $this->assertSame(1024, $file->fresh()->size);
        $this->assertSame(2, $file->fresh()->chunk_count);
    }

    public function test_status_defaults_to_active(): void
    {
        $file = UploadedFile::query()->create([
            'original_name' => 'file.txt',
            'stored_name' => 'stored.enc',
            'key_id' => '0123456789abcdef',
            'mime' => 'text/plain',
            'size' => 10,
            'content_hmac' => str_repeat('b', 64),
            'chunk_count' => 1,
        ]);

        $this->assertSame('active', $file->fresh()->status);
    }
}
