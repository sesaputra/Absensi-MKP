
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_piutangs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('piutang_id')
                ->constrained('piutangs')
                ->restrictOnDelete();

            $table->foreignId('keuangan_proyek_id')
                ->unique()
                ->constrained('keuangan_proyeks')
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_piutangs');
    }
};
