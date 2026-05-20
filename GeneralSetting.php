<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        // Header
        'header_contact_number',
        'header_whatsapp_number',
        'header_email',
        'header_title',
        'header_content',
        'header_image',

        // Favicon
        'favicon',

        // Footer
        'footer_contact_number',
        'footer_whatsapp_number',
        'footer_email',
        'footer_title',
        'footer_content',
        'footer_address',
        'footer_copyright',
        'footer_menu_1',
        'footer_menu_2',
        'footer_menu_3',
        'footer_image',

        // Socials
        'facebook',
        'twitter',
        'instagram',
        'linkedin',
        'youtube',
        'pinterest',
        'rss_feeds',

        // Scripts
        'header_script',

        // Dynamic toggles
        'data',
        
        'minimum_wallet_recharge'
    ];

    protected $casts = [
        'data' => 'array', // Ensure the data attribute is cast to an array
    ];
}
