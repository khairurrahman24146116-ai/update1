<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PPDBDocument extends Model
{
    protected $table = 'ppdb_documents';

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'akte' => 'Akte Kelahiran',
        'kartu_keluarga' => 'Kartu Keluarga',
        'surat_aktif' => 'Surat Keterangan Aktif',
    ];

    /**
     * @var list<string>
     */
    public const REQUIRED_TYPES = [
        'akte',
        'kartu_keluarga',
        'surat_aktif',
    ];

    /**
     * @var array<string, string>
     */
    public const STATUS_LABELS = [
        'belum' => 'Belum diunggah',
        'diunggah' => 'Menunggu verifikasi',
        'valid' => 'Valid',
        'ditolak' => 'Ditolak',
    ];

    protected $fillable = [
        'registration_id',
        'type',
        'status',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'note',
        'uploaded_at',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'uploaded_at' => 'datetime',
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

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
