
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_karyawan_sesi', function (Blueprint $table) {
            $table->id();

            // Relasi ke catatan absensi harian.
            $table->foreignId('absensi_karyawan_id')
                ->constrained('absensi_karyawan')
                ->cascadeOnDelete();

            // Sesi absensi.
            $table->enum('sesi', ['pagi', 'sore']);

            // Waktu diambil dari server, bukan jam perangkat pengguna.
            $table->timestamp('waktu_absen')
                ->useCurrent();

            // Foto bukti absensi.
            $table->string('foto');

            // Koordinat GPS.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Akurasi GPS dalam meter.
            $table->decimal('akurasi_gps', 8, 2)->nullable();

            // Kondisi GPS saat absensi dilakukan.
            $table->enum('status_gps', [
                'tersedia',
                'tidak_tersedia',
            ])->default('tersedia');

            // Wajib diisi jika GPS tidak tersedia.
            $table->text('alasan_gps_gagal')->nullable();

            // Khusus kebutuhan pencatatan tugas Sopir.
            $table->text('keterangan_tugas')->nullable();

            // Khusus Pengawas yang wajib memilih proyek.
            $table->foreignId('proyek_id')
                ->nullable()
                ->constrained('proyeks')
                ->nullOnDelete();

            // Keterangan pekerjaan ketika lembur.
            $table->text('keterangan_lembur')->nullable();

            // Durasi keterlambatan sesi pagi dalam menit.
            $table->unsignedInteger('terlambat_menit')->default(0);

            // Durasi lembur sesi sore dalam menit.
            $table->unsignedInteger('durasi_lembur_menit')->default(0);

            // Status validasi setiap sesi.
            $table->enum('status_validasi', [
                'Menunggu Persetujuan',
                'Disetujui',
                'Ditolak',
            ])->default('Menunggu Persetujuan');

            // Admin atau Super Admin yang memvalidasi.
            $table->foreignId('divalidasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('divalidasi_pada')->nullable();

            $table->text('catatan_validasi')->nullable();

            $table->timestamps();

            // Satu sesi pagi dan satu sesi sore per catatan harian.
            $table->unique(
                ['absensi_karyawan_id', 'sesi'],
                'absensi_karyawan_sesi_unique'
            );

            $table->index(['sesi', 'status_validasi']);
            $table->index('waktu_absen');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_karyawan_sesi');
    }
};
