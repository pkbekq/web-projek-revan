<?php

namespace App\Http\Controllers;

use App\Actions\SaveGuestVisit;
use App\Http\Requests\StoreGuestRequest;
use App\Models\Employee;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman publik: form pendaftaran tamu.
 */
class GuestbookController extends Controller
{
    /**
     * Tampilkan form pendaftaran tamu.
     */
    public function index(): Response
    {
        return Inertia::render('Guestbook/Index', [
            'employees' => Employee::query()
                ->active()
                ->orderBy('name')
                ->get(['id', 'name', 'position']),
            'purposes' => Guest::purposeOptions(),
        ]);
    }

    /**
     * Simpan kunjungan baru dari tamu (tanpa login).
     */
    public function store(StoreGuestRequest $request, SaveGuestVisit $saveGuestVisit): RedirectResponse
    {
        $saveGuestVisit->create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Terima kasih! Data kunjungan Anda berhasil disimpan.',
        ]);

        return back();
    }
}
