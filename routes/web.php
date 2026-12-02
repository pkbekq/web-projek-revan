<?php

use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\GuestbookController;
use Illuminate\Support\Facades\Route;

// Halaman publik: form buku tamu.
Route::get('/', [GuestbookController::class, 'index'])->name('home');
Route::post('/kunjungan', [GuestbookController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('guestbook.store');

Route::middleware(['auth'])->group(function () {
    Route::redirect('/dashboard', '/admin/tamu')->name('dashboard');
});

// Area admin (wajib login).
Route::middleware(['auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::redirect('/', '/admin/tamu')->name('home');

        Route::get('tamu', [GuestController::class, 'index'])->name('guests.index');
        Route::get('tamu/export', [GuestController::class, 'export'])->name('guests.export');
        Route::get('tamu/cetak', [GuestController::class, 'print'])->name('guests.print');
        Route::put('tamu/{guest}', [GuestController::class, 'update'])->name('guests.update');
        Route::delete('tamu/{guest}', [GuestController::class, 'destroy'])->name('guests.destroy');

        Route::get('pegawai', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('pegawai', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('pegawai/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('pegawai/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    });

require __DIR__.'/settings.php';
