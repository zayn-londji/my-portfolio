<x-filament-panels::page>
    <form wire:submit="save" class="zseo-page-form">
        {{ $this->form }}

        <div class="zseo-form-actions">
            <x-filament::button type="submit" size="lg">
                Enregistrer la configuration SEO
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
