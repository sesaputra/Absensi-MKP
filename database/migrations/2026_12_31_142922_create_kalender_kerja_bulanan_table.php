
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan identitas kalender kerja untuk setiap bulan.
     */
    public function up(): void
    {
        Schema::create('kalender_kerja_bulanan', function (Blueprint $table) {
            $table->id();

            // Periode kalender.
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');

            // Status kalender: draft atau sudah dipublikasikan.
            $table->enum('status', [
                'draft',
                'published',
            ])->default('draft');

            // User yang membuat kalender.
            $table->foreignId('dibuat_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // User yang memublikasikan kalender.
            $table->foreignId('dipublikasikan_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Waktu kalender dipublikasikan.
            $table->timestamp('dipublikasikan_pada')->nullable();

            $table->timestamps();

            // Satu bulan hanya boleh memiliki satu kalender.
            $table->unique(
                ['bulan', 'tahun'],
                'kalender_kerja_bulanan_periode_unique'
            );
        });
    }

    /**
     * Menghapus tabel kalender kerja bulanan.
     */
    public function down(): void
    {
        Schema::dropIfExists('kalender_kerja_bulanan');
    }
};
