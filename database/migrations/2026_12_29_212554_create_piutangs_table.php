
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('piutangs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('proyek_id')
                ->constrained('proyeks')
                ->restrictOnDelete();

            $table->date('tanggal');

            $table->decimal('nominal', 15, 2);

            $table->decimal('sisa_piutang', 15, 2);

            $table->string('status', 30)
                ->default('Belum Dibayar');

            $table->text('keterangan')->nullable();

            $table->timestamps();

            $table->index(['proyek_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('piutangs');
    }
};
