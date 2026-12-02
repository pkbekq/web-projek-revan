<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Satu catatan kunjungan tamu.
 *
 * @property int $id
 * @property string $name
 * @property string $institution
 * @property int|null $employee_id
 * @property string $meeting_with
 * @property string $purpose
 * @property string|null $purpose_other
 * @property Carbon $visit_at
 * @property string|null $contact
 * @property string|null $message
 * @property-read string $purpose_label
 * @property-read string $visit_at_input
 * @property-read string $visit_at_label
 * @property-read int $total_people
 */
class Guest extends Model
{
    /**
     * Pilihan tujuan kunjungan: slug => label.
     */
    public const PURPOSES = [
        'rapat' => 'Rapat',
        'konsultasi' => 'Konsultasi',
        'pengantaran_dokumen' => 'Pengantaran Dokumen',
        'audiensi' => 'Audiensi',
        'survei' => 'Survei',
        'lainnya' => 'Lainnya',
    ];

    /**
     * Pilihan tujuan dalam bentuk daftar {"value", "label"} untuk frontend.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function purposeOptions(): array
    {
        return collect(self::PURPOSES)
            ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /** @var list<string> */
    protected $fillable = [
        'name',
        'institution',
        'employee_id',
        'meeting_with',
        'purpose',
        'purpose_other',
        'visit_at',
        'contact',
        'message',
    ];

    /** @var list<string> */
    protected $appends = ['purpose_label', 'total_people', 'visit_at_input', 'visit_at_label'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return HasMany<GuestParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(GuestParticipant::class);
    }

    /**
     * Label tujuan siap tampil (termasuk teks "Lainnya").
     *
     * @return Attribute<string, never>
     */
    protected function purposeLabel(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->purpose === 'lainnya') {
                return $this->purpose_other ?: 'Lainnya';
            }

            return self::PURPOSES[$this->purpose] ?? $this->purpose;
        });
    }

    /**
     * Nilai siap pakai untuk input datetime-local pada form edit.
     *
     * @return Attribute<string, never>
     */
    protected function visitAtInput(): Attribute
    {
        return Attribute::get(fn (): string => $this->visit_at->format('Y-m-d\TH:i'));
    }

    /**
     * Tanggal kunjungan yang sudah diformat untuk ditampilkan.
     *
     * @return Attribute<string, never>
     */
    protected function visitAtLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->visit_at->translatedFormat('d M Y, H:i'));
    }

    /**
     * Total orang: tamu utama + seluruh peserta rombongan.
     *
     * @return Attribute<int, never>
     */
    protected function totalPeople(): Attribute
    {
        return Attribute::get(function (): int {
            $participants = $this->relationLoaded('participants')
                ? $this->participants->count()
                : $this->participants()->count();

            return $participants + 1;
        });
    }

    /**
     * Filter daftar tamu berdasarkan pencarian dan filter admin.
     *
     * @param  Builder<Guest>  $query
     * @param  array{q?: string|null, date?: string|null, purpose?: string|null, meeting_with?: string|null}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when(filled($filters['q'] ?? null), function (Builder $query) use ($filters): void {
                $term = '%'.trim((string) ($filters['q'] ?? '')).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('institution', 'like', $term)
                        ->orWhere('meeting_with', 'like', $term);
                });
            })
            ->when(filled($filters['date'] ?? null), function (Builder $query) use ($filters): void {
                $query->whereDate('visit_at', $filters['date'] ?? null);
            })
            ->when(filled($filters['purpose'] ?? null), function (Builder $query) use ($filters): void {
                $query->where('purpose', $filters['purpose'] ?? null);
            })
            ->when(filled($filters['meeting_with'] ?? null), function (Builder $query) use ($filters): void {
                $query->where('meeting_with', $filters['meeting_with'] ?? null);
            });
    }
}
