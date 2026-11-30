<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PPDBPayment extends Model
{
    protected $table = 'ppdb_payments';

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'belum_bayar' => 'Belum bayar',
        'menunggu_verifikasi' => 'Menunggu verifikasi',
        'lunas' => 'Lunas',
        'ditolak' => 'Ditolak',
    ];

    protected $fillable = [
        'registration_id',
        'method',
        'status',
        'amount',
        'proof_path',
        'proof_original_name',
        'proof_mime_type',
        'proof_size',
        'proof_uploaded_at',
        'note',
        'paid_at',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'proof_size' => 'integer',
            'proof_uploaded_at' => 'datetime',
            'paid_at' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PPDBRegistration::class, 'registration_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
