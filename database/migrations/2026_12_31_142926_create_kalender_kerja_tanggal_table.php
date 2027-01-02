
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan seluruh tanggal dan jenis hari dalam kalender bulanan.
     */
    public function up(): void
    {
        Schema::create('kalender_kerja_tanggal', function (Blueprint $table) {
            $table->id();

            // Relasi ke kalender bulanan.
            $table->foreignId('kalender_kerja_id')
                ->constrained('kalender_kerja_bulanan')
                ->cascadeOnDelete();

            // Tanggal kalender.
            $table->date('tanggal');

            // Jenis hari: kerja atau libur.
            $table->enum('jenis_hari', [
                'kerja',
                'libur',
            ])->default('kerja');

            // Keterangan tambahan untuk tanggal tertentu.
            $table->string('keterangan')->nullable();

            $table->timestamps();

            // Satu kalender tidak boleh memiliki tanggal yang sama lebih dari sekali.
            $table->unique(
                ['kalender_kerja_id', 'tanggal'],
                'kalender_kerja_tanggal_unique'
            );

            // Mempercepat pencarian berdasarkan tanggal dan jenis hari.
            $table->index(
                ['tanggal', 'jenis_hari'],
                'kalender_kerja_tanggal_jenis_index'
            );
        });
    }

    /**
     * Menghapus tabel tanggal kalender kerja.
     */
    public function down(): void
    {
        Schema::dropIfExists('kalender_kerja_tanggal');
    }
};
