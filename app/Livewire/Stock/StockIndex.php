<?php

namespace App\Livewire\Stock;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Manajemen Stok')]
class StockIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $typeFilter = '';

    public bool $showModal = false;

    public int|string $product_id = '';

    public string $movementType = 'IN';

    public int|string $quantity = 1;

    public string $description = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function openAdjustModal(?int $productId = null, string $type = 'IN'): void
    {
        $this->resetValidation();
        $this->product_id = $productId ?? '';
        $this->movementType = $type;

        if ($type === 'ADJUSTMENT' && $productId) {
            $this->quantity = Product::query()->find($productId)?->stock ?? 0;
        } else {
            $this->quantity = 1;
        }

        $this->description = '';
        $this->showModal = true;
    }

    public function saveMovement(StockService $stockService): void
    {
        $this->validate([
            'product_id' => ['required', 'exists:products,id'],
            'movementType' => ['required', 'in:IN,OUT,ADJUSTMENT'],
            'quantity' => ['required', 'integer', 'min:0'],
            'description' => ['required', 'string', 'max:255'],
        ], [
            'product_id.required' => 'Pilih produk terlebih dahulu.',
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.min' => 'Jumlah tidak boleh negatif.',
            'description.required' => 'Keterangan perubahan stok wajib diisi.',
        ]);

        try {
            $productId = (int) $this->product_id;
            $qty = (int) $this->quantity;
            $userId = (int) auth()->id();

            match ($this->movementType) {
                'IN' => $stockService->stockIn($productId, $userId, $qty, $this->description),
                'OUT' => $stockService->stockOut($productId, $userId, $qty, $this->description),
                'ADJUSTMENT' => $stockService->adjustStock($productId, $userId, $qty, $this->description),
            };

            $this->showModal = false;
            $this->dispatch('notify', message: 'Perubahan stok berhasil dicatat.', type: 'success');
        } catch (InvalidArgumentException $e) {
            $this->addError('quantity', $e->getMessage());
        }
    }

    public function render()
    {
        $lowStockProducts = Product::query()
            ->with('category')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->orderBy('stock')
            ->get();

        $movements = StockMovement::query()
            ->with(['product', 'user'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->whereHas('product', fn ($q) => $q->withTrashed()->where('name', 'like', $term)->orWhere('sku', 'like', $term))
                    ->orWhere('description', 'like', $term);
            })
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.stock.stock-index', [
            'lowStockProducts' => $lowStockProducts,
            'movements' => $movements,
            'products' => Product::query()->orderBy('name')->get(),
            'types' => StockMovementType::cases(),
        ]);
    }
}
