<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnvBackup extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'filename',
        'environment',
        'size',
        'checksum',
        'key_id',
        'reason',
        'is_last_known_good',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'is_last_known_good' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
