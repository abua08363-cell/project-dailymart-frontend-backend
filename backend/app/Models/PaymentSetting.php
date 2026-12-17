<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    protected $fillable = [
        'qris_enabled',
        'qris_image_path',
        'bank_transfer_enabled',
        'bank_accounts',
        'cod_enabled',
    ];

    protected function casts(): array
    {
        return [
            'qris_enabled' => 'boolean',
            'bank_transfer_enabled' => 'boolean',
            'cod_enabled' => 'boolean',
            'bank_accounts' => 'array',
        ];
    }
}
