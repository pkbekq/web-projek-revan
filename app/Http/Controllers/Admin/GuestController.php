<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SaveGuestVisit;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateGuestRequest;
use App\Models\Employee;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Dashboard admin: daftar, detail, edit, hapus, ekspor, dan cetak data tamu.
 */
class GuestController extends Controller
{
    /**
     * Daftar tamu dengan pencarian, filter, statistik, dan pagination.
     */
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        $guests = Guest::query()
            ->with('participants')
            ->filter($filters)
            ->orderByDesc('visit_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Guests', [
            'guests' => $guests,
            'filters' => $filters,
            'purposes' => Guest::purposeOptions(),
            // Gabungan pegawai terdaftar dan nama yang pernah diketik tamu.
            'employees' => Employee::query()
                ->pluck('name')
                ->merge(Guest::query()->distinct()->pluck('meeting_with'))
                ->filter()
                ->unique()
                ->sort()
                ->values(),
            'stats' => $this->stats(),
        ]);
    }

    /**
     * Perbarui data tamu (termasuk daftar peserta).
     */
    public function update(
        UpdateGuestRequest $request,
        Guest $guest,
        SaveGuestVisit $saveGuestVisit,
    ): RedirectResponse {
        $saveGuestVisit->update($guest, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data tamu berhasil diperbarui.',
        ]);

        return back();
    }

    /**
     * Hapus data tamu beserta pesertanya.
     */
    public function destroy(Guest $guest): RedirectResponse
    {
        $guest->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data tamu berhasil dihapus.',
        ]);

        return back();
    }

    /**
     * Ekspor data sesuai filter ke berkas CSV (kompatibel Excel).
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $filename = 'buku-tamu-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle !== false) {
                // BOM + pemisah ";" agar rapi saat dibuka di Excel versi Indonesia.
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [
                    'No',
                    'Waktu Kunjungan',
                    'Nama',
                    'Instansi',
                    'Bertemu Dengan',
                    'Jumlah Orang',
                    'Peserta',
                    'Tujuan',
                    'Kontak',
                    'Pesan',
                ], ';');

                $number = 1;

                Guest::query()
                    ->with('participants')
                    ->filter($filters)
                    ->orderByDesc('visit_at')
                    ->orderByDesc('id')
                    ->lazy(200)
                    ->each(function (Guest $guest) use ($handle, &$number): void {
                        fputcsv($handle, [
                            $number++,
                            $guest->visit_at->format('d/m/Y H:i'),
                            $this->csvSafe($guest->name),
                            $this->csvSafe($guest->institution),
                            $this->csvSafe($guest->meeting_with),
                            $guest->total_people,
                            $this->csvSafe($guest->participants->pluck('name')->implode(', ')),
                            $this->csvSafe($guest->purpose_label),
                            $this->csvSafe((string) $guest->contact),
                            $this->csvSafe((string) $guest->message),
                        ], ';');
                    });

                fclose($handle);
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Halaman laporan siap cetak (Ctrl/Cmd + P atau tombol Cetak).
     */
    public function print(Request $request): Response
    {
        $filters = $this->filters($request);

        $guests = Guest::query()
            ->with('participants')
            ->filter($filters)
            ->orderByDesc('visit_at')
            ->orderByDesc('id')
            ->limit(1000)
            ->get();

        return Inertia::render('Admin/Print', [
            'guests' => $guests,
            'filters' => $filters,
            'purposes' => Guest::purposeOptions(),
            'totalPeople' => $guests->sum('total_people'),
            'printedAt' => now()->translatedFormat('d F Y, H:i').' WIB',
        ]);
    }

    /**
     * Ambil filter dari query string dan bersihkan nilai yang tidak valid.
     *
     * @return array{q: string, date: string, purpose: string, meeting_with: string}
     */
    private function filters(Request $request): array
    {
        $date = $request->string('date')->toString();
        $purpose = $request->string('purpose')->toString();

        return [
            'q' => mb_substr($request->string('q')->trim()->toString(), 0, 100),
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : '',
            'purpose' => array_key_exists($purpose, Guest::PURPOSES) ? $purpose : '',
            'meeting_with' => mb_substr($request->string('meeting_with')->trim()->toString(), 0, 150),
        ];
    }

    /**
     * Statistik jumlah tamu hari ini, minggu ini, dan bulan ini.
     *
     * @return array{today: int, week: int, month: int}
     */
    private function stats(): array
    {
        $now = Carbon::now();

        return [
            'today' => Guest::query()
                ->whereBetween('visit_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
                ->count(),
            'week' => Guest::query()
                ->whereBetween('visit_at', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()])
                ->count(),
            'month' => Guest::query()
                ->whereBetween('visit_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
                ->count(),
        ];
    }

    /**
     * Cegah CSV formula injection saat berkas dibuka di Excel.
     */
    private function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
