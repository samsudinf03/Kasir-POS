<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class StoreSetting extends Model
{
    protected $fillable = [
        'store_name',
        'store_address',
        'store_phone',
        'tax_enabled',
        'tax_percentage',
        'receipt_footer',
        'receipt_paper_size',
    ];

    protected function casts(): array
    {
        return [
            'tax_enabled' => 'boolean',
            'tax_percentage' => 'float',
        ];
    }

    /**
     * Ambil pengaturan toko saat ini dengan cache ringan.
     */
    public static function current(): self
    {
        return Cache::remember('store_settings_current', 3600, function (): self {
            return self::query()->firstOrCreate(
                ['id' => 1],
                [
                    'store_name' => 'Toko Kasir POS',
                    'store_address' => 'Jl. Merdeka No. 123, Indonesia',
                    'store_phone' => '0812-3456-7890',
                    'tax_enabled' => false,
                    'tax_percentage' => 11.00,
                    'receipt_footer' => 'Terima kasih telah berbelanja! Barang yang sudah dibeli tidak dapat ditukar.',
                    'receipt_paper_size' => '58mm',
                ]
            );
        });
    }

    /**
     * Bersihkan cache pengaturan setelah diperbarui.
     */
    public static function clearCache(): void
    {
        Cache::forget('store_settings_current');
    }
}
