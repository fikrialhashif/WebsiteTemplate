<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'label',
        'route',
        'icon',
        'group_name',
        'sort_order',
        'is_core',
        'is_visible',
        'permission',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_core' => 'boolean',
            'is_visible' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Menu>  $query
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isActive(): bool
    {
        $pattern = str_ends_with($this->route, '.index')
            ? str_replace('.index', '.*', $this->route)
            : $this->route;

        return request()->routeIs($pattern);
    }

    public function isVisibleFor(?User $user): bool
    {
        // Menu core selalu tampil walau kolom is_visible diubah langsung di database.
        if (! $this->is_core && ! $this->is_visible) {
            return false;
        }

        return $this->permission === null || ($user?->can($this->permission) ?? false);
    }
}
