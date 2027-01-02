
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mendukung status belum ditentukan pada riwayat.
        DB::statement("
            ALTER TABLE riwayat_perubahan_kalender
            MODIFY jenis_hari_sebelumnya
            ENUM('kerja', 'libur', 'belum_ditentukan')
            NOT NULL
        ");

        DB::statement("
            ALTER TABLE riwayat_perubahan_kalender
            MODIFY jenis_hari_baru
            ENUM('kerja', 'libur', 'belum_ditentukan')
            NOT NULL
        ");

        // Menyimpan kategori libur sebelum dan sesudah perubahan.
        Schema::table('riwayat_perubahan_kalender', function (Blueprint $table) {
            $table->enum('jenis_libur_sebelumnya', [
                'libur_nasional',
                'cuti_bersama',
            ])->nullable()->after('jenis_hari_sebelumnya');

            $table->enum('jenis_libur_baru', [
                'libur_nasional',
                'cuti_bersama',
            ])->nullable()->after('jenis_hari_baru');
        });
    }

    public function down(): void
    {
        // Menghindari nilai enum yang tidak valid saat rollback.
        DB::table('riwayat_perubahan_kalender')
            ->where('jenis_hari_sebelumnya', 'belum_ditentukan')
            ->update(['jenis_hari_sebelumnya' => 'kerja']);

        DB::table('riwayat_perubahan_kalender')
            ->where('jenis_hari_baru', 'belum_ditentukan')
            ->update(['jenis_hari_baru' => 'kerja']);

        Schema::table('riwayat_perubahan_kalender', function (Blueprint $table) {
            $table->dropColumn([
                'jenis_libur_sebelumnya',
                'jenis_libur_baru',
            ]);
        });

        DB::statement("
            ALTER TABLE riwayat_perubahan_kalender
            MODIFY jenis_hari_sebelumnya
            ENUM('kerja', 'libur')
            NOT NULL
        ");

        DB::statement("
            ALTER TABLE riwayat_perubahan_kalender
            MODIFY jenis_hari_baru
            ENUM('kerja', 'libur')
            NOT NULL
        ");
    }
};
