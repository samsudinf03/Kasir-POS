<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@kasirpos.test'],
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'role' => UserRole::ADMIN,
                'is_active' => true,
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'kasir@kasirpos.test'],
            [
                'name' => 'Kasir Utama',
                'username' => 'kasir',
                'password' => Hash::make('password'),
                'role' => UserRole::KASIR,
                'is_active' => true,
            ]
        );

        StoreSetting::current();

        $categories = [
            ['name' => 'Makanan Ringan', 'description' => 'Snack, biskuit, dan camilan kemasan'],
            ['name' => 'Minuman', 'description' => 'Air mineral, teh, kopi, dan minuman dingin'],
            ['name' => 'Sembako', 'description' => 'Kebutuhan pokok harian rumah tangga'],
            ['name' => 'Alat Tulis', 'description' => 'Perlengkapan tulis kantor dan sekolah'],
        ];

        $categoryMap = [];
        foreach ($categories as $cat) {
            $slug = Str::slug($cat['name']);
            $category = Category::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $cat['name'], 'description' => $cat['description']]
            );
            $categoryMap[$cat['name']] = $category->id;
        }

        $products = [
            [
                'category' => 'Minuman',
                'sku' => 'MNM-001',
                'barcode' => '8991001001001',
                'name' => 'Air Mineral 600ml',
                'purchase_price' => 2200,
                'selling_price' => 3500,
                'stock' => 48,
                'minimum_stock' => 10,
                'unit' => 'botol',
            ],
            [
                'category' => 'Minuman',
                'sku' => 'MNM-002',
                'barcode' => '8991001001002',
                'name' => 'Teh Botol Kemasan 350ml',
                'purchase_price' => 3500,
                'selling_price' => 5000,
                'stock' => 36,
                'minimum_stock' => 10,
                'unit' => 'botol',
            ],
            [
                'category' => 'Minuman',
                'sku' => 'MNM-003',
                'barcode' => '8991001001003',
                'name' => 'Kopi Susu Kaleng 240ml',
                'purchase_price' => 5500,
                'selling_price' => 8000,
                'stock' => 24,
                'minimum_stock' => 6,
                'unit' => 'kaleng',
            ],
            [
                'category' => 'Makanan Ringan',
                'sku' => 'MKN-001',
                'barcode' => '8992001001001',
                'name' => 'Keripik Kentang Original 68g',
                'purchase_price' => 7500,
                'selling_price' => 10500,
                'stock' => 20,
                'minimum_stock' => 5,
                'unit' => 'pcs',
            ],
            [
                'category' => 'Makanan Ringan',
                'sku' => 'MKN-002',
                'barcode' => '8992001001002',
                'name' => 'Biskuit Cokelat 120g',
                'purchase_price' => 6000,
                'selling_price' => 8500,
                'stock' => 18,
                'minimum_stock' => 5,
                'unit' => 'pcs',
            ],
            [
                'category' => 'Sembako',
                'sku' => 'SMB-001',
                'barcode' => '8993001001001',
                'name' => 'Minyak Goreng Pouch 1L',
                'purchase_price' => 15500,
                'selling_price' => 18500,
                'stock' => 15,
                'minimum_stock' => 5,
                'unit' => 'pouch',
            ],
            [
                'category' => 'Sembako',
                'sku' => 'SMB-002',
                'barcode' => '8993001001002',
                'name' => 'Gula Pasir Kemasan 1kg',
                'purchase_price' => 14000,
                'selling_price' => 17000,
                'stock' => 4,
                'minimum_stock' => 5,
                'unit' => 'kg',
            ],
            [
                'category' => 'Alat Tulis',
                'sku' => 'ATK-001',
                'barcode' => '8994001001001',
                'name' => 'Pulpen Gel Hitam 0.5mm',
                'purchase_price' => 2500,
                'selling_price' => 4500,
                'stock' => 60,
                'minimum_stock' => 12,
                'unit' => 'pcs',
            ],
        ];

        foreach ($products as $item) {
            $product = Product::query()->firstOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $categoryMap[$item['category']],
                    'barcode' => $item['barcode'],
                    'name' => $item['name'],
                    'purchase_price' => $item['purchase_price'],
                    'selling_price' => $item['selling_price'],
                    'stock' => $item['stock'],
                    'minimum_stock' => $item['minimum_stock'],
                    'unit' => $item['unit'],
                    'is_active' => true,
                ]
            );

            if ($product->wasRecentlyCreated && $product->stock > 0) {
                StockMovement::query()->create([
                    'product_id' => $product->id,
                    'user_id' => $admin->id,
                    'type' => StockMovementType::IN,
                    'quantity' => $product->stock,
                    'stock_before' => 0,
                    'stock_after' => $product->stock,
                    'description' => 'Stok awal produk (Seeder)',
                ]);
            }
        }
    }
}
