<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan kunjungan tamu.
     */
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('institution');
            // Pegawai yang dituju (opsional, di-resolve dari nama saat submit).
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            // Nama yang dituju selalu disimpan agar riwayat tetap utuh.
            $table->string('meeting_with');
            $table->string('purpose'); // rapat, konsultasi, pengantaran_dokumen, dst.
            $table->string('purpose_other')->nullable(); // keterangan jika memilih "Lainnya"
            $table->dateTime('visit_at');
            $table->string('contact')->nullable(); // nomor HP atau email
            $table->text('message')->nullable();
            $table->timestamps();

            $table->index('visit_at');
            $table->index('institution');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guests');
    }
};
