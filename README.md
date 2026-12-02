# Buku Tamu Digital

Aplikasi buku tamu untuk kantor/instansi. Tamu mengisi formulir kunjungan
tanpa login, lalu petugas mengelola datanya melalui dashboard admin.

Dibangun dengan **Laravel 13**, **Inertia.js 3**, **Vue 3**, **Tailwind CSS 4**,
dan **Fortify** (autentikasi). Database default memakai **SQLite** sehingga
tidak perlu memasang server database terpisah.

---

## Fitur

### Form tamu (publik, tanpa login)

- Nama lengkap, asal instansi, dan orang yang dituju (dengan saran nama pegawai).
- Peserta/rombongan dinamis (tambah & hapus) dengan total orang otomatis.
- Tanggal & jam kunjungan otomatis terisi hari ini dan jam sekarang, tetap bisa diubah.
- Tujuan kunjungan (Rapat, Konsultasi, Pengantaran Dokumen, Audiensi, Survei,
  Lainnya + kolom keterangan).
- Nomor HP/email dan pesan opsional.
- Validasi server, notifikasi sukses, dan formulir otomatis dikosongkan.

### Dashboard admin (wajib login)

- Login username & kata sandi; halaman admin tidak bisa diakses tanpa login.
- Ringkasan statistik tamu hari ini, minggu ini, dan bulan ini.
- Tabel tamu dengan pencarian (nama/instansi/orang yang dituju), filter tanggal,
  filter tujuan, filter orang yang dituju, dan pagination.
- Klik baris untuk melihat detail lengkap termasuk daftar peserta.
- Edit data tamu (termasuk peserta) dan hapus data dengan konfirmasi.
- Ekspor CSV (kompatibel Excel) sesuai filter dan halaman laporan siap cetak.
- Kelola daftar pegawai/orang yang dituju (tambah, ubah, hapus, aktif/nonaktif).

---

## Prasyarat

- PHP **8.3+** dengan ekstensi `pdo_sqlite`, `mbstring`, `openssl`
- Composer 2
- Node.js **20+** dan npm
- (Opsional) MySQL/MariaDB bila tidak memakai SQLite

---

## Menjalankan di komputer lokal

```bash
# 1. Ambil kode proyek
git clone <url-repo> buku-tamu
cd buku-tamu

# 2. Instal dependensi PHP
composer install

# 3. Siapkan file environment
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate

# 4. Siapkan database SQLite
#    File database.sqlite biasanya sudah ada di folder database/.
#    Jika belum, buat dengan perintah:
touch database/database.sqlite   # Windows (Git Bash): touch database/database.sqlite

# 5. Buat tabel + akun admin awal + data contoh
php artisan migrate --seed

# 6. Instal dependensi frontend dan build aset
npm install
npm run build

# 7. Jalankan aplikasi
php artisan serve
```

Buka <http://localhost:8000>.

Untuk pengembangan dengan hot reload, jalankan `npm run dev` di terminal lain
(sebagai ganti `npm run build`).

### Akun admin awal

| Username | Kata sandi |
| -------- | ---------- |
| `admin`  | `admin123` |

> Segera ganti kata sandi setelah login pertama. Halaman pengaturan akun ada di
> `/settings/profile` (profil) dan `/settings/security` (kata sandi). Anda juga
> bisa mengubah kredensial awal di `database/seeders/DatabaseSeeder.php`.

Seeder juga membuat beberapa pegawai contoh dan 4 kunjungan demo agar dashboard
langsung terlihat. Untuk mengosongkan seluruh data dan memulai dari nol:

```bash
php artisan migrate:fresh --seed
```

---

## Struktur database

| Tabel                | Isi                                                                             |
| -------------------- | ------------------------------------------------------------------------------- |
| `guests`             | Satu kunjungan: nama, instansi, orang yang dituju, tujuan, waktu, kontak, pesan |
| `guest_participants` | Peserta/rombongan; `guest_id` → `guests.id` (hapus berantai)                    |
| `employees`          | Daftar pegawai/orang yang dituju (nama, jabatan, status aktif)                  |
| `users`              | Akun petugas; kolom `username` untuk login, kata sandi di-hash                  |

Relasi `guests.employee_id` menghubungkan kunjungan ke pegawai bila nama yang
dituju cocok dengan daftar pegawai. Nama yang dituju tetap disimpan di kolom
`meeting_with`, sehingga riwayat tidak berubah saat pegawai dihapus/diubah.

---

## Alur pemakaian

1. Tamu membuka halaman utama (`/`) dan mengisi formulir.
2. Petugas membuka `/login` lalu masuk dengan username dan kata sandi.
3. Petugas memantau data di `/admin/tamu`: mencari, memfilter, membuka detail,
   mengedit, atau menghapus data.
4. Tombol **Ekspor CSV** mengunduh data sesuai filter aktif; **Cetak Laporan**
   membuka halaman laporan siap dicetak (A4 landscape).
5. Daftar orang yang dituju dikelola di `/admin/pegawai`. Nama yang aktif akan
   muncul sebagai saran pada formulir tamu.

---

## Keamanan

- Semua input divalidasi di server melalui Form Request
  (`app/Http/Requests/*`).
- Query database memakai Eloquent/query builder dengan parameter binding,
  sehingga aman dari SQL injection.
- Tampilan memakai Vue (auto-escaping) sehingga aman dari XSS; teks pengguna
  tidak pernah dirender sebagai HTML mentah.
- Kata sandi admin di-hash otomatis (cast `hashed`) — tidak pernah disimpan polos.
- Form publik dibatasi 20 kiriman per menit per IP, login dilindungi rate limit,
  dan semua form dilindungi CSRF token.
- Pendaftaran akun publik dinonaktifkan; akun petugas dibuat lewat seeder.

---

## Menggunakan MySQL (opsional)

Ubah bagian database pada `.env`, lalu jalankan ulang migrasi:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=buku_tamu
DB_USERNAME=root
DB_PASSWORD=
```

```bash
php artisan migrate --seed
```

---

## Perintah yang sering dipakai

```bash
php artisan serve          # jalankan server lokal
npm run dev                # hot reload frontend
npm run build              # build aset produksi
php artisan test           # jalankan seluruh test
./vendor/bin/pint          # rapikan format kode PHP
npm run types:check        # cek tipe TypeScript/Vue
```

## Struktur kode utama

```
app/
├─ Actions/SaveGuestVisit.php        # simpan/ubah kunjungan + peserta
├─ Http/Controllers/GuestbookController.php
├─ Http/Controllers/Admin/           # data tamu & pegawai
├─ Http/Requests/                    # validasi form
└─ Models/Guest.php, GuestParticipant.php, Employee.php

resources/js/
├─ pages/Guestbook/Index.vue         # form tamu publik
├─ pages/Admin/Guests.vue            # dashboard data tamu
├─ pages/Admin/Employees.vue         # kelola pegawai
├─ pages/Admin/Print.vue             # laporan siap cetak
├─ pages/auth/Login.vue              # login petugas
└─ layouts/AdminLayout.vue

lang/id/                             # pesan validasi Bahasa Indonesia
```
