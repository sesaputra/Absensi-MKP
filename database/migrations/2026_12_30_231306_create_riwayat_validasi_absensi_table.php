
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_validasi_absensi', function (Blueprint $table) {
            $table->id();

            // Sesi absensi yang divalidasi.
            $table->foreignId('absensi_karyawan_sesi_id')
                ->constrained('absensi_karyawan_sesi')
                ->restrictOnDelete();

            // Admin atau Super Admin yang melakukan validasi.
            $table->foreignId('validator_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Tindakan yang dilakukan.
            $table->enum('aksi', [
                'Disetujui',
                'Ditolak',
            ]);

            // Alasan atau catatan validasi.
            $table->text('catatan')->nullable();

            // Waktu validasi.
            $table->timestamp('divalidasi_pada');

            $table->timestamps();

            $table->index([
                'absensi_karyawan_sesi_id',
                'divalidasi_pada',
            ], 'riwayat_validasi_sesi_waktu_index');

            $table->index('validator_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_validasi_absensi');
    }
};
