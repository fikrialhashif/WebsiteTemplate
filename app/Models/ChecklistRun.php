<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistRun extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'environment',
        'results',
        'run_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'results' => 'array',
            'run_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'run_by');
    }
}
