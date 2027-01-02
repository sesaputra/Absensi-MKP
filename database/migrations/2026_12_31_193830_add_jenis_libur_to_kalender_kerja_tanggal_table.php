
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menambahkan status belum ditentukan.
        DB::statement("
            ALTER TABLE kalender_kerja_tanggal
            MODIFY jenis_hari
            ENUM('kerja', 'libur', 'belum_ditentukan')
            NOT NULL DEFAULT 'kerja'
        ");

        // Menyimpan kategori libur dari API.
        Schema::table('kalender_kerja_tanggal', function (Blueprint $table) {
            $table->enum('jenis_libur', [
                'libur_nasional',
                'cuti_bersama',
            ])->nullable()->after('jenis_hari');
        });
    }

    public function down(): void
    {
        // Mengembalikan status yang belum ditentukan
        // menjadi kerja sebelum menghapus enum tersebut.
        DB::table('kalender_kerja_tanggal')
            ->where('jenis_hari', 'belum_ditentukan')
            ->update(['jenis_hari' => 'kerja']);

        Schema::table('kalender_kerja_tanggal', function (Blueprint $table) {
            $table->dropColumn('jenis_libur');
        });

        DB::statement("
            ALTER TABLE kalender_kerja_tanggal
            MODIFY jenis_hari
            ENUM('kerja', 'libur')
            NOT NULL DEFAULT 'kerja'
        ");
    }
};
