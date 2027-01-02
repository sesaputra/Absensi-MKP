
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE users
            MODIFY role ENUM(
                'super_admin',
                'admin',
                'pengawas',
                'karyawan'
            ) NOT NULL DEFAULT 'pengawas'
        ");
    }

    public function down(): void
    {
        // Kembalikan akun karyawan ke role pengawas
        // sebelum menghapus nilai enum karyawan.
        DB::table('users')
            ->where('role', 'karyawan')
            ->update(['role' => 'pengawas']);

        DB::statement("
            ALTER TABLE users
            MODIFY role ENUM(
                'super_admin',
                'admin',
                'pengawas'
            ) NOT NULL DEFAULT 'pengawas'
        ");
    }
};
