
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_karyawan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pegawai_id')
                ->constrained('pegawais')
                ->restrictOnDelete();

            $table->date('tanggal');

            $table->enum('status_harian', [
                'Belum Lengkap',
                'Full',
                'Setengah Hari',
                'Alfa',
            ])->default('Belum Lengkap');

            $table->timestamps();

            // Satu pegawai hanya memiliki satu catatan per tanggal.
            $table->unique(
                ['pegawai_id', 'tanggal'],
                'absensi_karyawan_pegawai_tanggal_unique'
            );

            $table->index(['tanggal', 'status_harian']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_karyawan');
    }
};
