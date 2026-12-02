<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pegawai / orang yang dapat dituju oleh tamu.
 *
 * @property int $id
 * @property string $name
 * @property string|null $position
 * @property bool $is_active
 */
class Employee extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'position', 'is_active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Guest, $this>
     */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /**
     * Hanya pegawai yang masih aktif ditampilkan di form tamu.
     *
     * @param  Builder<Employee>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
