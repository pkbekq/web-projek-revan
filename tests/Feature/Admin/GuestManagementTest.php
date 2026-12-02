<?php

use App\Models\Employee;
use App\Models\Guest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Helper lokal: buat satu kunjungan lengkap dengan peserta.
 */
function makeGuestRecord(array $overrides = []): Guest
{
    $guest = Guest::create([
        'name' => 'Rizky Maulana',
        'institution' => 'PT Nusantara Jaya',
        'meeting_with' => 'Budi Santoso',
        'purpose' => 'rapat',
        'visit_at' => now(),
        ...$overrides,
    ]);

    $guest->participants()->create(['name' => 'Fajar Nugroho']);

    return $guest;
}

test('tamu tanpa login tidak bisa mengakses dashboard admin', function () {
    $this->get('/admin/tamu')->assertRedirect('/login');
    $this->get('/admin/pegawai')->assertRedirect('/login');
});

test('tamu tanpa login tidak bisa mengubah atau menghapus data', function () {
    $guest = makeGuestRecord();

    $this->put("/admin/tamu/{$guest->id}", [
        'name' => 'Diubah Tanpa Izin',
        'institution' => 'PT Uji',
        'meeting_with' => 'Budi Santoso',
        'visit_at' => '2026-12-01T09:30',
        'purpose' => 'rapat',
    ])->assertRedirect('/login');

    $this->delete("/admin/tamu/{$guest->id}")->assertRedirect('/login');

    expect($guest->refresh()->name)->toBe('Rizky Maulana');
});

test('daftar tamu dibagi per halaman dan bisa difilter tanggal', function () {
    // 12 kunjungan hari ini, 1 kunjungan kemarin.
    foreach (range(1, 12) as $index) {
        makeGuestRecord(['name' => "Tamu {$index}"]);
    }
    makeGuestRecord(['name' => 'Tamu Kemarin', 'visit_at' => now()->subDay()]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin/tamu')
        ->assertInertia(fn (Assert $page) => $page
            ->has('guests.data', 10)
            ->where('guests.total', 13)
            ->where('guests.last_page', 2));

    $this->actingAs($user)
        ->get('/admin/tamu?page=2')
        ->assertInertia(fn (Assert $page) => $page->has('guests.data', 3));

    $this->actingAs($user)
        ->get('/admin/tamu?date='.now()->subDay()->toDateString())
        ->assertInertia(fn (Assert $page) => $page
            ->has('guests.data', 1)
            ->where('guests.data.0.name', 'Tamu Kemarin'));
});

test('admin dapat melihat daftar tamu beserta statistik', function () {
    makeGuestRecord();

    $this->actingAs(User::factory()->create())
        ->get('/admin/tamu')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Guests')
            ->has('guests.data', 1)
            ->has('stats')
            ->where('stats.today', 1)
            ->where('stats.month', 1));
});

test('pencarian dan filter tujuan menyaring daftar tamu', function () {
    makeGuestRecord(['name' => 'Rizky Maulana', 'purpose' => 'rapat']);
    makeGuestRecord([
        'name' => 'Ayu Puspita',
        'institution' => 'Universitas Merdeka',
        'purpose' => 'survei',
    ]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin/tamu?q=Ayu')
        ->assertInertia(fn (Assert $page) => $page->has('guests.data', 1));

    $this->actingAs($user)
        ->get('/admin/tamu?purpose=survei')
        ->assertInertia(fn (Assert $page) => $page->has('guests.data', 1));
});

test('admin dapat memperbarui data tamu dan pesertanya', function () {
    $guest = makeGuestRecord();

    $this->actingAs(User::factory()->create())
        ->put("/admin/tamu/{$guest->id}", [
            'name' => 'Rizky Maulana Edit',
            'institution' => 'PT Nusantara Jaya',
            'meeting_with' => 'Siti Aminah',
            'visit_at' => '2026-12-02T10:00',
            'purpose' => 'lainnya',
            'purpose_other' => 'Wawancara',
            'participants' => ['Peserta Baru'],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $guest->refresh()->load('participants');

    expect($guest->name)->toBe('Rizky Maulana Edit');
    expect($guest->purpose_label)->toBe('Wawancara');
    expect($guest->participants->pluck('name')->all())->toBe(['Peserta Baru']);
});

test('admin dapat menghapus data tamu beserta pesertanya', function () {
    $guest = makeGuestRecord();

    $this->actingAs(User::factory()->create())
        ->delete("/admin/tamu/{$guest->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('guests', ['id' => $guest->id]);
    $this->assertDatabaseMissing('guest_participants', ['guest_id' => $guest->id]);
});

test('admin dapat mengekspor data ke csv sesuai filter', function () {
    makeGuestRecord(['name' => 'Rizky Maulana']);

    $response = $this->actingAs(User::factory()->create())
        ->get('/admin/tamu/export');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
    expect($response->streamedContent())->toContain('Rizky Maulana');
});

test('halaman cetak laporan menampilkan data kunjungan', function () {
    makeGuestRecord();

    $this->actingAs(User::factory()->create())
        ->get('/admin/tamu/cetak')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Print')
            ->has('guests', 1));
});

test('admin dapat mengelola daftar orang yang dituju', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/admin/pegawai', [
            'name' => 'Budi Santoso',
            'position' => 'Kepala Bagian Umum',
            'is_active' => true,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $employee = Employee::firstOrFail();
    expect($employee->name)->toBe('Budi Santoso');

    $this->actingAs($user)
        ->put("/admin/pegawai/{$employee->id}", [
            'name' => 'Budi Santoso, S.Kom',
            'position' => 'Kepala Bagian Umum',
            'is_active' => false,
        ])
        ->assertRedirect();

    expect($employee->refresh()->is_active)->toBeFalse();

    $this->actingAs($user)
        ->delete("/admin/pegawai/{$employee->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
});
