
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            // Waktu absensi
            $table->time('waktu_masuk')->nullable();
            $table->time('waktu_pulang')->nullable();

            // GPS saat masuk dan pulang
            $table->decimal('latitude_masuk', 10, 7)->nullable();
            $table->decimal('longitude_masuk', 10, 7)->nullable();

            $table->decimal('latitude_pulang', 10, 7)->nullable();
            $table->decimal('longitude_pulang', 10, 7)->nullable();

            // Perhitungan keterlambatan dan lembur
            $table->unsignedInteger('terlambat_menit')->default(0);
            $table->unsignedInteger('durasi_lembur_menit')->default(0);

            // Persetujuan lembur
            $table->enum('status_lembur', [
                'Menunggu Persetujuan',
                'Disetujui',
                'Ditolak',
            ])->nullable();

            $table->unsignedBigInteger('divalidasi_oleh')->nullable();
            $table->timestamp('divalidasi_pada')->nullable();
            $table->text('catatan_validasi')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn([
                'waktu_masuk',
                'waktu_pulang',
                'latitude_masuk',
                'longitude_masuk',
                'latitude_pulang',
                'longitude_pulang',
                'terlambat_menit',
                'durasi_lembur_menit',
                'status_lembur',
                'divalidasi_oleh',
                'divalidasi_pada',
                'catatan_validasi',
            ]);
        });
    }
};
