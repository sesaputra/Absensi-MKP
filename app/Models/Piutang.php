<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Piutang extends Model
{
    use HasFactory;

    protected $table = 'piutangs';

    protected $fillable = [
        'proyek_id',
        'tanggal',
        'nominal',
        'sisa_piutang',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nominal' => 'decimal:2',
        'sisa_piutang' => 'decimal:2',
    ];

    /**
     * Piutang milik proyek.
     */
    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    /**
     * Riwayat pembayaran piutang.
     */
    public function pembayaranPiutangs(): HasMany
    {
        return $this->hasMany(
            PembayaranPiutang::class,
            'piutang_id'
        );
    }
}
