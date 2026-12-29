<x-filament-panels::page>
    @php($status = $this->status)

    <div class="zseo-stack">
        {{-- KPI Status Row --}}
        <div class="zseo-kpi-grid">
            <div class="zseo-card">
                <p class="zseo-kpi-label">Driver de cache</p>
                <div class="zseo-kpi-row">
                    <span class="zseo-kpi-value" style="font-size: 1.45rem; text-transform: uppercase;">{{ $status['cache_driver'] }}</span>
                </div>
            </div>

            <div class="zseo-card">
                <p class="zseo-kpi-label">Vues Blade compilées</p>
                <div class="zseo-kpi-row">
                    <span class="zseo-kpi-value">{{ $status['compiled_views_count'] }}</span>
                    <span class="zseo-pill is-info">fichier(s)</span>
                </div>
            </div>

            <div class="zseo-card">
                <p class="zseo-kpi-label">Config &amp; Routes</p>
                <div class="zseo-kpi-row">
                    <span class="zseo-pill {{ $status['config_cached'] ? 'is-emerald' : 'is-info' }}">
                        Config : {{ $status['config_cached'] ? 'En cache' : 'Dynamique' }}
                    </span>
                    <span class="zseo-pill {{ $status['routes_cached'] ? 'is-emerald' : 'is-info' }}">
                        Routes : {{ $status['routes_cached'] ? 'En cache' : 'Dynamique' }}
                    </span>
                </div>
            </div>

            <div class="zseo-card">
                <p class="zseo-kpi-label">Caches SEO actifs</p>
                <div class="zseo-kpi-row">
                    <span class="zseo-pill {{ $status['sitemap_cached'] ? 'is-emerald' : 'is-info' }}">
                        Sitemap {{ $status['sitemap_cached'] ? '✓' : '—' }}
                    </span>
                    <span class="zseo-pill {{ $status['redirects_cached'] ? 'is-emerald' : 'is-info' }}">
                        301 {{ $status['redirects_cached'] ? '✓' : '—' }}
                    </span>
                    <span class="zseo-pill {{ $status['settings_cached'] ? 'is-emerald' : 'is-info' }}">
                        Réglages {{ $status['settings_cached'] ? '✓' : '—' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Granular Actions Grid --}}
        <div class="zseo-split">
            <div class="zseo-card">
                <div class="zseo-card-header">
                    <h3 class="zseo-card-title">Purges ciblées</h3>
                </div>
                <div class="zseo-check-list">
                    <div class="zseo-issue-row">
                        <div class="zseo-issue-main">
                            <p class="zseo-issue-title">Cache SEO (Sitemap, 301, Réglages)</p>
                            <p class="zseo-issue-detail">À utiliser après une série de modifications d’articles, de redirections ou de métadonnées dans {{ $status['cache_driver'] }}.</p>
                        </div>
                        <x-filament::button wire:click="clearSeo" color="gray" size="sm">Vider SEO</x-filament::button>
                    </div>

                    <div class="zseo-issue-row">
                        <div class="zseo-issue-main">
                            <p class="zseo-issue-title">Vues Blade compilées</p>
                            <p class="zseo-issue-detail">Utile après un changement visuel si un ancien template reste servi (<code>view:clear</code>).</p>
                        </div>
                        <x-filament::button wire:click="clearViews" color="gray" size="sm">Vider vues</x-filament::button>
                    </div>

                    <div class="zseo-issue-row">
                        <div class="zseo-issue-main">
                            <p class="zseo-issue-title">Configuration, routes &amp; événements</p>
                            <p class="zseo-issue-detail">Efface <code>config:clear</code>, <code>route:clear</code> et <code>event:clear</code>.</p>
                        </div>
                        <x-filament::button wire:click="clearConfigAndRoutes" color="gray" size="sm">Effacer</x-filament::button>
                    </div>
                </div>
            </div>

            <div class="zseo-card">
                <div class="zseo-card-header">
                    <h3 class="zseo-card-title">Bonnes pratiques &amp; Santé</h3>
                </div>
                <div class="zseo-check-list">
                    <div class="zseo-check-item">
                        <span class="zseo-icon zseo-icon-ok">✓</span>
                        <div class="zseo-check-body">
                            <p class="zseo-check-title">Invalidation automatique SEO</p>
                            <p class="zseo-check-detail">Les sauvegardes dans « Centre SEO », « Paramètres du site » et « Redirections » invalident déjà automatiquement les clés SEO concernées.</p>
                        </div>
                    </div>

                    <div class="zseo-check-item">
                        <span class="zseo-icon zseo-icon-ok">✓</span>
                        <div class="zseo-check-body">
                            <p class="zseo-check-title">Après un déploiement Coolify</p>
                            <p class="zseo-check-detail">Si vous modifiez une variable d’environnement dans Coolify, purgez la config puis cliquez sur « Optimiser pour la prod ».</p>
                        </div>
                    </div>

                    <div class="zseo-check-item">
                        <span class="zseo-icon {{ $status['not_found_logs_count'] > 0 ? 'zseo-icon-warn' : 'zseo-icon-ok' }}">{{ $status['not_found_logs_count'] > 0 ? '!' : '✓' }}</span>
                        <div class="zseo-check-body">
                            <p class="zseo-check-title">Journal des 404 : {{ $status['not_found_logs_count'] }} entrée(s)</p>
                            <p class="zseo-check-detail">Consultez « Moniteur 404 » dans le groupe SEO pour transformer les erreurs fréquentes en redirections 301 en 1 clic.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
