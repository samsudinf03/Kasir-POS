<?php

namespace App\Livewire\Settings;

use App\Models\StoreSetting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Pengaturan Toko')]
class StoreSettingIndex extends Component
{
    public string $store_name = '';

    public string $store_address = '';

    public string $store_phone = '';

    public bool $tax_enabled = false;

    public float|string $tax_percentage = 11;

    public string $receipt_footer = '';

    public string $receipt_paper_size = '58mm';

    public function mount(): void
    {
        $setting = StoreSetting::current();
        $this->store_name = $setting->store_name;
        $this->store_address = $setting->store_address ?? '';
        $this->store_phone = $setting->store_phone ?? '';
        $this->tax_enabled = $setting->tax_enabled;
        $this->tax_percentage = $setting->tax_percentage;
        $this->receipt_footer = $setting->receipt_footer ?? '';
        $this->receipt_paper_size = $setting->receipt_paper_size;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'tax_enabled' => ['boolean'],
            'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'receipt_paper_size' => ['required', 'in:58mm,80mm'],
        ], [
            'store_name.required' => 'Nama toko wajib diisi.',
            'tax_percentage.min' => 'Persentase pajak minimal 0%.',
            'tax_percentage.max' => 'Persentase pajak maksimal 100%.',
        ]);

        StoreSetting::current()->update($validated);
        StoreSetting::clearCache();

        $this->dispatch('notify', message: 'Pengaturan toko berhasil disimpan.', type: 'success');
    }

    public function render()
    {
        return view('livewire.settings.store-setting-index');
    }
}
