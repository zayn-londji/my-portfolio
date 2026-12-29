<x-filament-panels::page>
    <div class="zl-compliance-page">
        <div class="zl-compliance-overview">
            <article class="zl-compliance-stat">
                <p>Bandeau cookies</p>
                <strong>{{ $overview['banner'] }}</strong>
                <span>Version {{ $this->data['legal_consent_version'] ?? '2' }}</span>
            </article>
            <article class="zl-compliance-stat">
                <p>Traceurs actifs</p>
                <strong>{{ $overview['trackers'] }}</strong>
                <span>Chargés après le consentement</span>
            </article>
            <article class="zl-compliance-stat {{ $overview['host'] === 'À compléter' ? 'is-warning' : '' }}">
                <p>Fiche hébergeur</p>
                <strong>{{ $overview['host'] }}</strong>
                <span>{{ $this->data['legal_host_name'] ?? '' }}</span>
            </article>
            <article class="zl-compliance-stat">
                <p>Pages publiques</p>
                <strong>{{ $overview['documents'] }}</strong>
                <span>Mentions, confidentialité, cookies, conditions</span>
            </article>
        </div>

        <div class="zl-compliance-callout">
            <div>
                <strong>À vérifier avant publication</strong>
                <p>Le statut juridique, les coordonnées de l’hébergeur, les prestataires de paiement et les durées de conservation doivent correspondre à la situation réelle de l’activité.</p>
            </div>
            <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Voir la politique publique</a>
        </div>

        <form wire:submit="save" class="zl-compliance-form">
            {{ $this->form }}
            <div class="zl-compliance-actions">
                <span>Les modifications sont enregistrées dans les paramètres du site.</span>
                <x-filament::button type="submit" size="lg" icon="heroicon-o-check">Enregistrer les paramètres</x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
