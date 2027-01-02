<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranPiutang extends Model
{
    use HasFactory;

    protected $table = 'pembayaran_piutangs';

    protected $fillable = [
        'piutang_id',
        'keuangan_proyek_id',
    ];

    /**
     * Pembayaran ini untuk piutang apa?
     */
    public function piutang(): BelongsTo
    {
        return $this->belongsTo(
            Piutang::class,
            'piutang_id'
        );
    }

    /**
     * Transaksi pemasukan yang mencatat pembayaran.
     */
    public function keuanganProyek(): BelongsTo
    {
        return $this->belongsTo(
            KeuanganProyek::class,
            'keuangan_proyek_id'
        );
    }
}
