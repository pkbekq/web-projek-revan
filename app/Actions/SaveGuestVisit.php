<?php

namespace App\Actions;

use App\Models\Employee;
use App\Models\Guest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menyimpan / memperbarui kunjungan tamu beserta daftar pesertanya.
 *
 * Dipakai bersama oleh form publik dan form edit admin agar aturan
 * penyimpanan (resolve pegawai, normalisasi peserta) tetap konsisten.
 */
class SaveGuestVisit
{
    /**
     * @param  array<string, mixed>  $data  Data yang sudah lolos validasi.
     */
    public function create(array $data): Guest
    {
        return DB::transaction(function () use ($data): Guest {
            $guest = Guest::create($this->attributes($data));

            $this->syncParticipants($guest, $data['participants'] ?? []);

            return $guest;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Guest $guest, array $data): Guest
    {
        return DB::transaction(function () use ($guest, $data): Guest {
            $guest->update($this->attributes($data));

            $guest->participants()->delete();
            $this->syncParticipants($guest, $data['participants'] ?? []);

            return $guest;
        });
    }

    /**
     * Bentuk data yang disimpan ke tabel guests.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $meetingWith = trim((string) $data['meeting_with']);

        return [
            'name' => trim((string) $data['name']),
            'institution' => trim((string) $data['institution']),
            'meeting_with' => $meetingWith,
            // Hubungkan ke daftar pegawai bila namanya cocok (case-insensitive).
            'employee_id' => Employee::query()
                ->whereRaw('LOWER(name) = ?', [Str::lower($meetingWith)])
                ->value('id'),
            'purpose' => $data['purpose'],
            'purpose_other' => $data['purpose'] === 'lainnya'
                ? (trim((string) ($data['purpose_other'] ?? '')) ?: null)
                : null,
            'visit_at' => $data['visit_at'],
            'contact' => filled($data['contact'] ?? null) ? trim((string) $data['contact']) : null,
            'message' => filled($data['message'] ?? null) ? trim((string) $data['message']) : null,
        ];
    }

    /**
     * Simpan ulang daftar peserta, abaikan baris kosong dan duplikat.
     *
     * @param  array<int, string|null>  $participants
     */
    private function syncParticipants(Guest $guest, array $participants): void
    {
        collect($participants)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->take(50)
            ->each(fn (string $name) => $guest->participants()->create(['name' => $name]));
    }
}
