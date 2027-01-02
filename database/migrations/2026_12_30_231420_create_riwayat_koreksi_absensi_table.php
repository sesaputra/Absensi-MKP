
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_koreksi_absensi', function (Blueprint $table) {
            $table->id();

            // Sesi yang dikoreksi.
            $table->foreignId('absensi_karyawan_sesi_id')
                ->constrained('absensi_karyawan_sesi')
                ->restrictOnDelete();

            // Super Admin yang melakukan koreksi.
            $table->foreignId('dikoreksi_oleh')
                ->constrained('users')
                ->restrictOnDelete();

            // Alasan koreksi wajib dicatat.
            $table->text('alasan_koreksi');

            // Data sebelum dan sesudah koreksi.
            $table->json('data_sebelum');
            $table->json('data_sesudah');

            // Waktu koreksi.
            $table->timestamp('dikoreksi_pada');

            $table->timestamps();

            $table->index([
                'absensi_karyawan_sesi_id',
                'dikoreksi_pada',
            ], 'riwayat_koreksi_sesi_waktu_index');

            $table->index('dikoreksi_oleh');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_koreksi_absensi');
    }
};
