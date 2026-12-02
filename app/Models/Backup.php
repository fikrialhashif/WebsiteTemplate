<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Backup extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'filename',
        'disk',
        'size',
        'method',
        'checksum',
        'content_hmac',
        'encryption',
        'key_id',
        'trigger_type',
        'status',
        'error',
        'database_name',
        'database_version',
        'migration_version',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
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

    /**
     * @param  Builder<Backup>  $query
     */
    public function scopeSuccessful(Builder $query): void
    {
        $query->where('status', 'success');
    }
}
