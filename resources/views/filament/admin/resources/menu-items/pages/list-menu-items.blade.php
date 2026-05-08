<x-filament-panels::page>
    <div class="space-y-4" data-custom-filament-table>
        {{-- Custom search di luar table, tanpa card pembungkus --}}
        <div class="custom-search-wrapper w-full">
            <x-filament-tables::search-field
                :debounce="'500ms'"
                :on-blur="false"
                placeholder="Cari menu item..."
                wire-model="tableSearch"
            />
        </div>

        {{-- Default table Filament --}}
        {{ $this->table }}
    </div>
</x-filament-panels::page>
