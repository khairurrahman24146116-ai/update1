<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PPDBSetting extends Model
{
    protected $table = 'ppdb_settings';

    protected $fillable = [
        'offline_enabled',
        'payment_deadline_days',
        'payment_amount',
    ];

    protected function casts(): array
    {
        return [
            'offline_enabled' => 'boolean',
            'payment_deadline_days' => 'integer',
            'payment_amount' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(['id' => 1], [
            'offline_enabled' => false,
            'payment_deadline_days' => 7,
            'payment_amount' => 0,
        ]);
    }
}
