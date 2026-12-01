<?php

namespace Tests\Unit;

use Tests\TestCase;

class UploadConfigTest extends TestCase
{
    public function test_upload_config_uses_private_storage_and_fenc_defaults(): void
    {
        $this->assertSame('local', config('uploads.disk'));
        $this->assertSame('uploads', config('uploads.directory'));
        $this->assertSame(storage_path('app/keys/uploads'), config('uploads.keys_path'));
        $this->assertFalse(str_starts_with(config('uploads.keys_path'), public_path()));
        $this->assertSame('FENC', config('uploads.header_magic'));
        $this->assertSame(1, config('uploads.version'));
        $this->assertSame(1048576, config('uploads.chunk_size'));
        $this->assertSame(32, config('uploads.key_size'));
        $this->assertSame(8, config('uploads.nonce_prefix_size'));
        $this->assertSame(16, config('uploads.tag_length'));
    }

    public function test_upload_keys_are_gitignored(): void
    {
        $this->assertStringContainsString('/storage/app/keys/', file_get_contents(base_path('.gitignore')));
    }
}
