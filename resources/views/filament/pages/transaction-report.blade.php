<x-filament::page>
    {{ $this->form }}

    <x-filament::button wire:click="generate" class="mt-4">
        Generate Report
    </x-filament::button>
</x-filament::page>
