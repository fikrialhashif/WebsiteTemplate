<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UploadedFile extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'original_name',
        'stored_name',
        'key_id',
        'mime',
        'size',
        'content_hmac',
        'chunk_count',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_name' => 'encrypted',
            'stored_name' => 'encrypted',
            'size' => 'integer',
            'chunk_count' => 'integer',
        ];
    }
}
