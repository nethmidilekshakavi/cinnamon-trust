<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\Category;
use App\Models\FormOption;
use Illuminate\Support\Facades\Schema;

/**
 * The choices shown in the brand registration form (and checked again on the server).
 * The owner manages them in the admin panel (Form options). The lists below are the starting values
 * and the fallback if the database has none.
 */
class BrandOptions
{
    public const GROUPS = [
        'categories' => 'Brand category',
        'brand_types' => 'Brand type',
        'business_types' => 'Business type',
        'target_markets' => 'Target market',
        'shipping_methods' => 'Shipping methods',
        'certifications' => 'Certifications',
    ];

    public const CATEGORIES = [
        'Cinnamon sticks and quills',
        'Cinnamon powder',
        'Cinnamon tea',
        'Cinnamon oil and extracts',
        'Beauty and wellness (balm, perfume)',
        'Full range',
    ];

    public const BRAND_TYPES = [
        'Producer / grower',
        'Manufacturer',
        'Exporter',
        'Wholesaler / distributor',
        'Retail brand',
    ];

    public const BUSINESS_TYPES = [
        'Individual / sole proprietor',
        'Partnership',
        'Private limited company',
        'Cooperative / society',
        'Other',
    ];

    public const COUNTRIES = [
        'Sri Lanka', 'India', 'Maldives', 'Pakistan', 'Bangladesh', 'Nepal',
        'United Arab Emirates', 'Saudi Arabia', 'Qatar', 'Kuwait', 'Oman', 'Bahrain',
        'United Kingdom', 'Ireland', 'Germany', 'France', 'Netherlands', 'Belgium', 'Italy', 'Spain', 'Sweden', 'Switzerland',
        'United States', 'Canada', 'Mexico', 'Brazil',
        'Australia', 'New Zealand', 'Singapore', 'Malaysia', 'Thailand', 'Indonesia', 'Philippines', 'Vietnam',
        'Japan', 'South Korea', 'China', 'Hong Kong',
        'South Africa', 'Kenya', 'Egypt', 'Turkey', 'Russia', 'Other',
    ];

    public const TARGET_MARKETS = [
        'Sri Lanka', 'South Asia', 'Middle East', 'Europe', 'North America', 'Asia Pacific', 'Africa', 'Worldwide',
    ];

    public const SHIPPING_METHODS = [
        'Courier (DHL, FedEx)', 'Air freight', 'Sea freight', 'Postal service', 'Local delivery (Sri Lanka)', 'Customer pickup',
    ];

    public const CERTIFICATIONS = [
        'Organic', 'ISO 22000', 'HACCP', 'GMP', 'SLS (Sri Lanka Standards)', 'Fairtrade', 'Halal', 'Kosher', 'Export Development Board', 'Other',
    ];

    private static function defaults(string $group): array
    {
        return match ($group) {
            'categories' => self::CATEGORIES,
            'brand_types' => self::BRAND_TYPES,
            'business_types' => self::BUSINESS_TYPES,
            'target_markets' => self::TARGET_MARKETS,
            'shipping_methods' => self::SHIPPING_METHODS,
            'certifications' => self::CERTIFICATIONS,
            default => [],
        };
    }

    /** Choices shown in the form (hidden ones left out). */
    public static function shown(string $group): array
    {
        if (! Schema::hasTable('form_options')) {
            return self::defaults($group);
        }

        $list = FormOption::where('group', $group)->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->pluck('label')->all();

        return $list ?: self::defaults($group);
    }

    /** Every accepted value, hidden ones included, so brands that already chose one stay valid. */
    public static function values(string $group): array
    {
        if (! Schema::hasTable('form_options')) {
            return self::defaults($group);
        }

        $list = FormOption::where('group', $group)->pluck('label')->all();

        return $list ?: self::defaults($group);
    }

    public static function all(): array
    {
        return [
            'districts' => Brand::DISTRICTS,
            'categories' => self::shown('categories'),
            'brandTypes' => self::shown('brand_types'),
            'businessTypes' => self::shown('business_types'),
            'countries' => self::COUNTRIES,
            'targetMarkets' => self::shown('target_markets'),
            'shippingMethods' => self::shown('shipping_methods'),
            'certifications' => self::shown('certifications'),
        ];
    }

    /** English text => Sinhala text, for names the owner manages. Shared with every page. */
    public static function translations(): array
    {
        $map = [];

        if (Schema::hasTable('form_options')) {
            foreach (FormOption::whereNotNull('label_si')->where('label_si', '!=', '')->get(['label', 'label_si']) as $o) {
                $map[$o->label] = $o->label_si;
            }
        }

        if (Schema::hasColumn('categories', 'name_si')) {
            foreach (Category::whereNotNull('name_si')->where('name_si', '!=', '')->get(['name', 'name_si']) as $c) {
                $map[$c->name] = $c->name_si;
            }
        }

        return $map;
    }
}