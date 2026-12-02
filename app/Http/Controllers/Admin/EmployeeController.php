<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmployeeRequest;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengelolaan daftar "orang yang dituju" (pegawai).
 */
class EmployeeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Employees', [
            'employees' => Employee::query()
                ->withCount('guests')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        Employee::create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pegawai berhasil ditambahkan.',
        ]);

        return back();
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $employee->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data pegawai berhasil diperbarui.',
        ]);

        return back();
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        // Data tamu tetap tersimpan; relasi employee_id menjadi null.
        $employee->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pegawai berhasil dihapus.',
        ]);

        return back();
    }
}
