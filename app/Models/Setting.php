<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Simple key / value settings that the admin can change in the CMS. */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'announcement' => '',
        'hero_subtitle' => 'The marketplace where Sri Lankan cinnamon brands meet buyers around the world.',
        'welcome_heading' => 'Real Ceylon cinnamon, with facts you can check',
        'about_intro' => 'Cinnamon Trust is an online marketplace where Sri Lankan cinnamon brands list their products and buyers around the world can discover, compare and order them with confidence.',
        'footer_about' => 'A marketplace where Sri Lankan cinnamon brands meet buyers around the world.',
        'contact_email' => 'cinnamontrust.lk@gmail.com',
        'phone_1' => '077 272 8738',
        'phone_2' => '070 772 8738',
        'address_1' => '31/3, Jayasinha Mawatha,',
        'address_2' => 'Beruwala, Sri Lanka',
        'facebook_url' => '',
        'instagram_url' => '',
    ];

    /** Saved values on top of the defaults. */
    public static function site(): array
    {
        return array_merge(self::DEFAULTS, static::query()->pluck('value', 'key')->map(fn ($v) => (string) $v)->all());
    }
}