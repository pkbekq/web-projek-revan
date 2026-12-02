<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Guest;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Akun admin awal, daftar pegawai, dan beberapa contoh kunjungan
     * agar dashboard langsung terlihat saat pertama kali dijalankan.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator',
                'email' => 'admin@bukutamu.test',
                'email_verified_at' => now(),
                'password' => 'admin123', // otomatis di-hash oleh cast "hashed"
            ],
        );

        $employees = [
            ['name' => 'Budi Santoso', 'position' => 'Kepala Bagian Umum'],
            ['name' => 'Siti Aminah', 'position' => 'Sekretaris Pimpinan'],
            ['name' => 'Andi Pratama', 'position' => 'Staf Hubungan Masyarakat'],
            ['name' => 'Dewi Lestari', 'position' => 'Kepala Bidang Pelayanan'],
        ];

        foreach ($employees as $employee) {
            Employee::query()->updateOrCreate(
                ['name' => $employee['name']],
                [...$employee, 'is_active' => true],
            );
        }

        $this->seedDemoGuests();
    }

    /**
     * Contoh data kunjungan (aman dijalankan berulang).
     */
    private function seedDemoGuests(): void
    {
        if (Guest::query()->exists()) {
            return;
        }

        $samples = [
            [
                'name' => 'Rizky Maulana',
                'institution' => 'PT Nusantara Jaya',
                'meeting_with' => 'Budi Santoso',
                'purpose' => 'rapat',
                'visit_at' => now()->setTime(9, 30),
                'contact' => '0812-3456-7890',
                'message' => 'Membahas kerja sama pengadaan barang.',
                'participants' => ['Fajar Nugroho', 'Lina Marlina'],
            ],
            [
                'name' => 'Ayu Puspita',
                'institution' => 'Universitas Merdeka',
                'meeting_with' => 'Dewi Lestari',
                'purpose' => 'survei',
                'visit_at' => now()->subDays(1)->setTime(13, 0),
                'contact' => 'ayu.puspita@example.com',
                'message' => null,
                'participants' => ['Rudi Hartono'],
            ],
            [
                'name' => 'Hendra Wijaya',
                'institution' => 'Konsultan Pajak Sejahtera',
                'meeting_with' => 'Siti Aminah',
                'purpose' => 'konsultasi',
                'visit_at' => now()->subDays(3)->setTime(10, 15),
                'contact' => '0813-1122-3344',
                'message' => 'Konsultasi pelaporan pajak tahunan.',
                'participants' => [],
            ],
            [
                'name' => 'Maya Kartika',
                'institution' => 'Dinas Pendidikan Provinsi',
                'meeting_with' => 'Andi Pratama',
                'purpose' => 'pengantaran_dokumen',
                'visit_at' => now()->subDays(12)->setTime(8, 45),
                'contact' => null,
                'message' => 'Mengantar berkas undangan kegiatan.',
                'participants' => ['Yusuf Ramadhan', 'Nadia Putri', 'Bagus Setiawan'],
            ],
        ];

        foreach ($samples as $sample) {
            $participants = $sample['participants'];
            unset($sample['participants']);

            $guest = Guest::create([
                ...$sample,
                'purpose_other' => null,
                'employee_id' => Employee::query()
                    ->where('name', $sample['meeting_with'])
                    ->value('id'),
            ]);

            foreach ($participants as $participant) {
                $guest->participants()->create(['name' => $participant]);
            }
        }
    }
}
