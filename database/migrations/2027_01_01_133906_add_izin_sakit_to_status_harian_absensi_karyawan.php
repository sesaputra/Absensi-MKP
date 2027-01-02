
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi_karyawan', function (Blueprint $table) {
            $table->enum('status_harian', [
                'Belum Lengkap',
                'Full',
                'Setengah Hari',
                'Izin',
                'Sakit',
                'Alfa',
            ])->default('Belum Lengkap')->change();
        });
    }

    public function down(): void
    {
        Schema::table('absensi_karyawan', function (Blueprint $table) {
            $table->enum('status_harian', [
                'Belum Lengkap',
                'Full',
                'Setengah Hari',
                'Alfa',
            ])->default('Belum Lengkap')->change();
        });
    }
};
