
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan seluruh riwayat perubahan tanggal kalender kerja.
     */
    public function up(): void
    {
        Schema::create('riwayat_perubahan_kalender', function (Blueprint $table) {
            $table->id();

            // Relasi ke tanggal kalender yang mengalami perubahan.
            $table->foreignId('kalender_kerja_tanggal_id')
                ->constrained('kalender_kerja_tanggal')
                ->restrictOnDelete();

            // Jenis hari sebelum dan sesudah perubahan.
            $table->enum('jenis_hari_sebelumnya', [
                'kerja',
                'libur',
            ]);

            $table->enum('jenis_hari_baru', [
                'kerja',
                'libur',
            ]);

            // Keterangan sebelum dan sesudah perubahan.
            $table->string('keterangan_sebelumnya')->nullable();
            $table->string('keterangan_baru')->nullable();

            // Alasan perubahan wajib dicatat.
            $table->text('alasan_perubahan');

            // User yang melakukan perubahan.
            $table->foreignId('diubah_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Mempermudah pencarian riwayat berdasarkan waktu perubahan.
            $table->index(
                'created_at',
                'riwayat_perubahan_kalender_created_at_index'
            );
        });
    }

    /**
     * Menghapus tabel riwayat perubahan kalender.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_perubahan_kalender');
    }
};
