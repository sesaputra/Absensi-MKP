
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_izin_absensi', function (Blueprint $table) {
            $table->id();

            // Catatan absensi harian pegawai.
            $table->foreignId('absensi_karyawan_id')
                ->constrained('absensi_karyawan')
                ->restrictOnDelete();

            // Jenis keterangan.
            $table->enum('jenis', [
                'Sakit',
                'Izin',
            ]);

            // NULL berarti berlaku satu hari penuh.
            // Jika diisi, hanya berlaku untuk sesi tersebut.
            $table->enum('sesi', [
                'pagi',
                'sore',
            ])->nullable();

            // Alasan wajib diisi.
            $table->text('alasan');

            // Bukti pendukung bersifat opsional.
            $table->string('bukti')->nullable();

            // Admin atau Super Admin yang mencatat.
            $table->foreignId('dicatat_oleh')
                ->constrained('users')
                ->restrictOnDelete();

            // Waktu pencatatan.
            $table->timestamp('dicatat_pada');

            $table->timestamps();

            $table->index([
                'absensi_karyawan_id',
                'jenis',
            ], 'status_izin_absensi_pegawai_jenis_index');

            $table->index('dicatat_oleh');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_izin_absensi');
    }
};
