
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kalender_kerja_tanggal', function (Blueprint $table) {
            $table->enum('sumber_data', ['default', 'api', 'manual'])
                ->default('default')
                ->after('jenis_libur');
        });

        // Tandai tanggal yang sudah memiliki riwayat perubahan
        // sebagai perubahan manual.
        DB::table('kalender_kerja_tanggal')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('riwayat_perubahan_kalender')
                    ->whereColumn(
                        'riwayat_perubahan_kalender.kalender_kerja_tanggal_id',
                        'kalender_kerja_tanggal.id'
                    );
            })
            ->update(['sumber_data' => 'manual']);
    }

    public function down(): void
    {
        Schema::table('kalender_kerja_tanggal', function (Blueprint $table) {
            $table->dropColumn('sumber_data');
        });
    }
};
