<?php

namespace App\Livewire\Products;

use App\Enums\StockMovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Manajemen Produk')]
class ProductIndex extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $stockFilter = 'all';

    public bool $showModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public ?Product $detailProduct = null;

    public int|string $category_id = '';

    public string $sku = '';

    public string $barcode = '';

    public string $name = '';

    public string $description = '';

    public int|string $purchase_price = 0;

    public int|string $selling_price = 0;

    public int|string $stock = 0;

    public int|string $minimum_stock = 5;

    public string $unit = 'pcs';

    public bool $is_active = true;

    public mixed $image = null;

    public ?string $existingImage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStockFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->category_id = Category::query()->orderBy('name')->value('id') ?? '';
        $this->sku = 'PRD-'.strtoupper(Str::random(6));
        $this->barcode = '';
        $this->name = '';
        $this->description = '';
        $this->purchase_price = 0;
        $this->selling_price = 0;
        $this->stock = 0;
        $this->minimum_stock = 5;
        $this->unit = 'pcs';
        $this->is_active = true;
        $this->image = null;
        $this->existingImage = null;
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $product = Product::query()->findOrFail($id);
        $this->editingId = $product->id;
        $this->category_id = $product->category_id;
        $this->sku = $product->sku ?? '';
        $this->barcode = $product->barcode ?? '';
        $this->name = $product->name;
        $this->description = $product->description ?? '';
        $this->purchase_price = $product->purchase_price;
        $this->selling_price = $product->selling_price;
        $this->stock = $product->stock;
        $this->minimum_stock = $product->minimum_stock;
        $this->unit = $product->unit ?? 'pcs';
        $this->is_active = $product->is_active;
        $this->image = null;
        $this->existingImage = $product->image;
        $this->showModal = true;
    }

    public function openDetailModal(int $id): void
    {
        $this->detailProduct = Product::query()->with('category')->findOrFail($id);
        $this->showDetailModal = true;
    }

    public function save(StockService $stockService): void
    {
        $barcodeValue = trim($this->barcode) !== '' ? trim($this->barcode) : null;
        $this->barcode = $barcodeValue ?? '';

        $validated = $this->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($this->editingId)],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('products', 'barcode')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'purchase_price' => ['required', 'integer', 'min:0'],
            'selling_price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'unit' => ['required', 'string', 'max:30'],
            'is_active' => ['boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'sku.required' => 'SKU produk wajib diisi.',
            'sku.unique' => 'SKU sudah digunakan oleh produk lain.',
            'barcode.unique' => 'Barcode sudah digunakan oleh produk lain.',
            'name.required' => 'Nama produk wajib diisi.',
            'purchase_price.min' => 'Harga modal tidak boleh negatif.',
            'selling_price.min' => 'Harga jual tidak boleh negatif.',
            'stock.min' => 'Stok tidak boleh negatif.',
            'minimum_stock.min' => 'Stok minimum tidak boleh negatif.',
            'image.image' => 'File harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $imagePath = $this->existingImage;
        if ($this->image) {
            if ($this->existingImage) {
                Storage::disk('public')->delete($this->existingImage);
            }
            $imagePath = $this->image->store('products', 'public');
        }

        $data = [
            'category_id' => (int) $validated['category_id'],
            'sku' => trim($validated['sku']),
            'barcode' => $barcodeValue,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ? trim($validated['description']) : null,
            'purchase_price' => (int) $validated['purchase_price'],
            'selling_price' => (int) $validated['selling_price'],
            'minimum_stock' => (int) $validated['minimum_stock'],
            'unit' => trim($validated['unit']),
            'image' => $imagePath,
            'is_active' => (bool) $validated['is_active'],
        ];

        if ($this->editingId) {
            $product = Product::query()->findOrFail($this->editingId);
            $newStock = (int) $validated['stock'];

            DB::transaction(function () use ($product, $data, $newStock, $stockService): void {
                $product->update($data);
                if ($newStock !== $product->stock) {
                    $stockService->adjustStock(
                        $product->id,
                        (int) auth()->id(),
                        $newStock,
                        'Penyesuaian stok melalui edit produk'
                    );
                }
            });

            $this->dispatch('notify', message: 'Produk berhasil diperbarui.', type: 'success');
        } else {
            $initialStock = (int) $validated['stock'];
            $data['stock'] = $initialStock;

            DB::transaction(function () use ($data, $initialStock): void {
                $product = Product::query()->create($data);
                if ($initialStock > 0) {
                    StockMovement::query()->create([
                        'product_id' => $product->id,
                        'user_id' => (int) auth()->id(),
                        'type' => StockMovementType::IN,
                        'quantity' => $initialStock,
                        'stock_before' => 0,
                        'stock_after' => $initialStock,
                        'description' => 'Stok awal produk baru',
                    ]);
                }
            });

            $this->dispatch('notify', message: 'Produk baru berhasil ditambahkan.', type: 'success');
        }

        $this->showModal = false;
        $this->reset(['editingId', 'image', 'existingImage']);
    }

    public function toggleActive(int $id): void
    {
        $product = Product::query()->findOrFail($id);
        $product->update(['is_active' => ! $product->is_active]);
        $statusLabel = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->dispatch('notify', message: "Produk \"{$product->name}\" berhasil {$statusLabel}.", type: 'success');
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        $product = Product::query()->withCount('transactionDetails')->findOrFail($this->deletingId);

        if ($product->transaction_details_count > 0) {
            // Produk yang pernah dipakai transaksi tidak dihapus permanen: cukup nonaktifkan + soft delete
            $product->update(['is_active' => false]);
            $product->delete();
            $this->dispatch('notify', message: 'Produk pernah digunakan dalam transaksi sehingga dinonaktifkan & diarsipkan.', type: 'success');
        } else {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $product->forceDelete();
            $this->dispatch('notify', message: 'Produk berhasil dihapus permanen.', type: 'success');
        }

        $this->showDeleteModal = false;
        $this->deletingId = null;
    }

    public function render()
    {
        $products = Product::query()
            ->with('category')
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhere('barcode', 'like', $term);
                });
            })
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->stockFilter === 'low', fn ($q) => $q->whereColumn('stock', '<=', 'minimum_stock')->where('stock', '>', 0))
            ->when($this->stockFilter === 'out', fn ($q) => $q->where('stock', '<=', 0))
            ->latest()
            ->paginate(12);

        return view('livewire.products.product-index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }
}
