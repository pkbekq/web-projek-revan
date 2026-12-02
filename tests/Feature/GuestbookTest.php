<?php

use App\Models\Employee;
use App\Models\Guest;
use Inertia\Testing\AssertableInertia as Assert;

test('halaman formulir tamu dapat dibuka', function () {
    Employee::create(['name' => 'Budi Santoso', 'position' => 'Kabag Umum']);

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Guestbook/Index')
            ->has('employees', 1)
            ->has('purposes', 6));
});

test('tamu dapat mengirim data kunjungan beserta peserta', function () {
    Employee::create(['name' => 'Budi Santoso', 'position' => 'Kabag Umum']);

    $response = $this->post('/kunjungan', [
        'name' => 'Rizky Maulana',
        'institution' => 'PT Nusantara Jaya',
        'meeting_with' => 'Budi Santoso',
        'visit_at' => '2026-12-01T09:30',
        'purpose' => 'rapat',
        'contact' => '0812-3456-7890',
        'message' => 'Membahas kerja sama.',
        'participants' => ['Fajar Nugroho', '', 'Lina Marlina'],
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    $guest = Guest::with('participants')->firstOrFail();

    expect($guest->name)->toBe('Rizky Maulana');
    expect($guest->employee_id)->toBe(Employee::first()->id);
    expect($guest->participants)->toHaveCount(2); // baris kosong diabaikan
    expect($guest->total_people)->toBe(3);
    expect($guest->purpose_label)->toBe('Rapat');
});

test('tujuan lainnya wajib disertai keterangan', function () {
    $response = $this->post('/kunjungan', [
        'name' => 'Rizky Maulana',
        'institution' => 'PT Nusantara Jaya',
        'meeting_with' => 'Budi Santoso',
        'visit_at' => '2026-12-01T09:30',
        'purpose' => 'lainnya',
    ]);

    $response->assertSessionHasErrors('purpose_other');
    expect(Guest::count())->toBe(0);
});

test('validasi menolak field wajib yang kosong', function () {
    $response = $this->post('/kunjungan', []);

    $response->assertSessionHasErrors([
        'name',
        'institution',
        'meeting_with',
        'visit_at',
        'purpose',
    ]);
});

test('data tamu disimpan apa adanya tanpa menjalankan skrip', function () {
    $this->post('/kunjungan', [
        'name' => '<script>alert("xss")</script>',
        'institution' => 'PT Uji',
        'meeting_with' => 'Budi Santoso',
        'visit_at' => '2026-12-01T09:30',
        'purpose' => 'konsultasi',
    ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('guests', [
        'name' => '<script>alert("xss")</script>',
    ]);
});
