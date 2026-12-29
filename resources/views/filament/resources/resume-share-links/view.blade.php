<x-filament-panels::page>
    @php
        $link = $this->record->loadMissing(['resume', 'events']);
        $events = $link->events;
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs font-medium text-gray-500">Vues du CV</div>
            <div class="mt-1 text-2xl font-bold">{{ $link->views_count }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs font-medium text-gray-500">Téléchargements PDF</div>
            <div class="mt-1 text-2xl font-bold">{{ $link->downloads_count }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs font-medium text-gray-500">Pages visitées sur le site</div>
            <div class="mt-1 text-2xl font-bold text-primary-600">{{ $link->site_visits_count }}</div>
        </div>
        <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-4">
            <div class="text-xs font-medium text-gray-500">Statut / Expiration</div>
            <div class="mt-1 text-lg font-bold">{{ $link->statusLabel() }}</div>
            <div class="text-xs text-gray-500">{{ $link->expires_at?->format('d/m/Y H:i') ?: 'Sans expiration' }}</div>
        </div>
    </div>

    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-5 space-y-2 text-sm">
        <div class="font-bold text-base">{{ $link->label }}</div>
        <div class="text-gray-600 dark:text-gray-300">
            CV : <strong>{{ $link->resume?->title }}</strong>
            @if ($link->recipient_name || $link->recipient_company)
                · Destinataire : <strong>{{ implode(' — ', array_filter([$link->recipient_name, $link->recipient_company])) }}</strong>
            @endif
        </div>
        <div class="font-mono text-xs break-all text-gray-500">{{ $link->publicUrl() }}</div>
    </div>

    <div class="rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 p-5">
        <h3 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-4">Chronologie du parcours recruteur ({{ $events->count() }})</h3>

        @if ($events->isEmpty())
            <p class="text-sm text-gray-500">Aucune activité enregistrée pour ce lien.</p>
        @else
            <div class="space-y-3">
                @foreach ($events as $ev)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-lg border border-gray-100 dark:border-white/10 p-3">
                        <div class="space-y-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $ev->badgeClass() }}">
                                {{ $ev->eventLabel() }}
                            </span>
                            <div class="text-sm font-medium">
                                {{ $ev->page_title ?: $ev->path ?: '—' }}
                                @if ($ev->path)
                                    <span class="text-xs font-mono text-gray-400 ml-1">{{ $ev->path }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-gray-500">
                                {{ $ev->device_type ?: 'desktop' }} · {{ $ev->browser ?: 'Autre' }}
                                @if ($ev->referrer)
                                    · Référent : {{ \Illuminate\Support\Str::limit($ev->referrer, 60) }}
                                @endif
                            </div>
                        </div>
                        <div class="text-xs text-gray-500 whitespace-nowrap">
                            {{ $ev->created_at?->format('d/m/Y H:i:s') }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
