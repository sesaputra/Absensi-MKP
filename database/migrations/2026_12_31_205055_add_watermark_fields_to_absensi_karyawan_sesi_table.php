
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi_karyawan_sesi', function (Blueprint $table) {
            // Foto asli tetap disimpan pada kolom foto.
            $table->string('foto_watermark')
                ->nullable()
                ->after('foto');

            // Nama lokasi hasil reverse geocoding.
            $table->string('lokasi')
                ->nullable()
                ->after('akurasi_gps');
        });
    }

    public function down(): void
    {
        Schema::table('absensi_karyawan_sesi', function (Blueprint $table) {
            $table->dropColumn([
                'foto_watermark',
                'lokasi',
            ]);
        });
    }
};
