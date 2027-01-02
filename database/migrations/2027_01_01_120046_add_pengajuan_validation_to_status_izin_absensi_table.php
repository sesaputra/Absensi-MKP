
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('status_izin_absensi', function (Blueprint $table) {
            // Pegawai yang mengajukan Izin atau Sakit.
            $table->foreignId('diajukan_oleh')
                ->nullable()
                ->after('absensi_karyawan_id')
                ->constrained('pegawais')
                ->restrictOnDelete();

            // Waktu pengajuan.
            $table->timestamp('diajukan_pada')
                ->nullable()
                ->after('dicatat_pada');

            // Status validasi pengajuan.
            $table->enum('status_pengajuan', [
                'Menunggu Persetujuan',
                'Disetujui',
                'Ditolak',
            ])->default('Menunggu Persetujuan')
              ->after('diajukan_pada');

            // Admin atau Super Admin yang memvalidasi.
            $table->foreignId('divalidasi_oleh')
                ->nullable()
                ->after('status_pengajuan')
                ->constrained('users')
                ->nullOnDelete();

            // Waktu validasi.
            $table->timestamp('divalidasi_pada')
                ->nullable()
                ->after('divalidasi_oleh');

            // Catatan keputusan Admin.
            $table->text('catatan_validasi')
                ->nullable()
                ->after('divalidasi_pada');

            // Indeks untuk pencarian pengajuan.
            $table->index(
                ['status_pengajuan', 'jenis'],
                'status_izin_pengajuan_jenis_index'
            );
        });

        // Kolom lama dipertahankan, tetapi dibuat opsional
        // karena pengajuan baru menggunakan diajukan_oleh.
        Schema::table('status_izin_absensi', function (Blueprint $table) {
            $table->foreignId('dicatat_oleh')
                ->nullable()
                ->change();

            $table->timestamp('dicatat_pada')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('status_izin_absensi', function (Blueprint $table) {
            $table->dropIndex('status_izin_pengajuan_jenis_index');

            $table->dropForeign(['diajukan_oleh']);
            $table->dropForeign(['divalidasi_oleh']);

            $table->dropColumn([
                'diajukan_oleh',
                'diajukan_pada',
                'status_pengajuan',
                'divalidasi_oleh',
                'divalidasi_pada',
                'catatan_validasi',
            ]);
        });

        // Kolom lama tetap nullable agar rollback tidak
        // gagal jika sudah terdapat data pengajuan baru.
    }
};
