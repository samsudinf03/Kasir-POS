<?php

namespace App\Livewire\Categories;

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Manajemen Kategori')]
class CategoryIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deletingId = null;

    public string $name = '';

    public string $description = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->name = '';
        $this->description = '';
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $category = Category::query()->findOrFail($id);
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';
        $this->showModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah terdaftar.',
        ]);

        $slug = Str::slug($validated['name']);
        $data = [
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => $validated['description'] ? trim($validated['description']) : null,
        ];

        if ($this->editingId) {
            Category::query()->findOrFail($this->editingId)->update($data);
            $this->dispatch('notify', message: 'Kategori berhasil diperbarui.', type: 'success');
        } else {
            Category::query()->create($data);
            $this->dispatch('notify', message: 'Kategori baru berhasil ditambahkan.', type: 'success');
        }

        $this->showModal = false;
        $this->reset(['editingId', 'name', 'description']);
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

        $category = Category::query()->withCount('products')->findOrFail($this->deletingId);

        if ($category->products_count > 0) {
            $this->showDeleteModal = false;
            $this->deletingId = null;
            $this->dispatch('notify', message: 'Kategori tidak dapat dihapus karena masih memiliki produk.', type: 'error');

            return;
        }

        $category->delete();
        $this->showDeleteModal = false;
        $this->deletingId = null;
        $this->dispatch('notify', message: 'Kategori berhasil dihapus.', type: 'success');
    }

    public function render()
    {
        $categories = Category::query()
            ->withCount('products')
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term);
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.categories.category-index', [
            'categories' => $categories,
        ]);
    }
}
