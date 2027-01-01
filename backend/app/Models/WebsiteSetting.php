<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteSetting extends Model
{
    protected $fillable = [
        'site_name', 'tagline', 'description', 'logo_path',
        'address', 'phone', 'whatsapp', 'email',
        'facebook_url', 'instagram_url', 'x_url', 'pinterest_url',
        'opening_days', 'opening_time', 'closing_time',
        'is_open', 'footer_text',
    ];

    protected function casts(): array
    {
        return ['is_open' => 'boolean'];
    }
}
