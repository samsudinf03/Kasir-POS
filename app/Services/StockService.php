<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    /**
     * Catat penambahan stok masuk (pembelian/restok).
     */
    public function stockIn(int $productId, int $userId, int $quantity, ?string $description = null): StockMovement
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Jumlah stok masuk harus lebih dari 0.');
        }

        return DB::transaction(function () use ($productId, $userId, $quantity, $description): StockMovement {
            $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
            $stockBefore = $product->stock;
            $stockAfter = $stockBefore + $quantity;

            $product->update(['stock' => $stockAfter]);

            return StockMovement::query()->create([
                'product_id' => $product->id,
                'user_id' => $userId,
                'type' => StockMovementType::IN,
                'quantity' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'description' => $description ?: 'Penambahan stok masuk',
            ]);
        });
    }

    /**
     * Catat pengurangan stok keluar (rusak, kedaluwarsa, pemakaian internal).
     */
    public function stockOut(int $productId, int $userId, int $quantity, ?string $description = null): StockMovement
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Jumlah stok keluar harus lebih dari 0.');
        }

        return DB::transaction(function () use ($productId, $userId, $quantity, $description): StockMovement {
            $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
            $stockBefore = $product->stock;
            $stockAfter = $stockBefore - $quantity;

            if ($stockAfter < 0) {
                throw new InvalidArgumentException("Stok produk \"{$product->name}\" tidak mencukupi (tersisa {$stockBefore}).");
            }

            $product->update(['stock' => $stockAfter]);

            return StockMovement::query()->create([
                'product_id' => $product->id,
                'user_id' => $userId,
                'type' => StockMovementType::OUT,
                'quantity' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'description' => $description ?: 'Pengurangan stok keluar',
            ]);
        });
    }

    /**
     * Sesuaikan stok ke jumlah fisik aktual (stock opname).
     */
    public function adjustStock(int $productId, int $userId, int $newStock, ?string $description = null): StockMovement
    {
        if ($newStock < 0) {
            throw new InvalidArgumentException('Stok fisik tidak boleh bernilai negatif.');
        }

        return DB::transaction(function () use ($productId, $userId, $newStock, $description): StockMovement {
            $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
            $stockBefore = $product->stock;
            $diff = abs($newStock - $stockBefore);

            $product->update(['stock' => $newStock]);

            return StockMovement::query()->create([
                'product_id' => $product->id,
                'user_id' => $userId,
                'type' => StockMovementType::ADJUSTMENT,
                'quantity' => $diff,
                'stock_before' => $stockBefore,
                'stock_after' => $newStock,
                'description' => $description ?: "Penyesuaian stok dari {$stockBefore} menjadi {$newStock}",
            ]);
        });
    }
}
