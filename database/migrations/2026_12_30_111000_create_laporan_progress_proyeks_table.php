
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_progress_proyeks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('proyek_id')
                ->constrained('proyeks')
                ->cascadeOnDelete();

            $table->foreignId('pengawas_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('tanggal');

            $table->bigInteger('nominal_struktur')->default(0);
            $table->bigInteger('nominal_arsitektur')->default(0);
            $table->bigInteger('nominal_mep')->default(0);

            $table->text('keterangan')->nullable();

            $table->string('lampiran')->nullable();

            $table->timestamps();

            $table->index(
                ['proyek_id', 'tanggal'],
                'laporan_progress_proyek_tanggal_index'
            );

            $table->index('pengawas_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_progress_proyeks');
    }
};
