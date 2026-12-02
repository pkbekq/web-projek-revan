<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Peserta / anggota rombongan dari sebuah kunjungan.
 *
 * @property int $id
 * @property int $guest_id
 * @property string $name
 */
class GuestParticipant extends Model
{
    /** @var list<string> */
    protected $fillable = ['guest_id', 'name'];

    /**
     * @return BelongsTo<Guest, $this>
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
