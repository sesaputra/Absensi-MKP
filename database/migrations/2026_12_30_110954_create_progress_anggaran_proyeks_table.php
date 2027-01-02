
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_anggaran_proyeks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('proyek_id')
                ->constrained('proyeks')
                ->cascadeOnDelete();

            $table->enum('jenis_pekerjaan', [
                'Struktur',
                'Arsitektur',
                'MEP',
            ]);

            $table->bigInteger('alokasi_anggaran')->default(0);

            $table->timestamps();

            // Satu jenis pekerjaan hanya boleh memiliki
            // satu alokasi anggaran dalam satu proyek.
            $table->unique(
                ['proyek_id', 'jenis_pekerjaan'],
                'progress_anggaran_proyek_jenis_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_anggaran_proyeks');
    }
};
