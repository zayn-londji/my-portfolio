<div>
    @if ($submitted)
        <div class="rounded-[26px] bg-[#0d1118] text-white p-8 sm:p-12 text-center">
            <span class="inline-flex size-12 rounded-full bg-[#2563eb] items-center justify-center text-white text-lg font-bold">✓</span>
            <h3 class="mt-5 text-2xl sm:text-3xl font-semibold">Message bien reçu.</h3>
            <p class="mt-3 text-sm text-white/75 leading-relaxed max-w-md mx-auto">
                Merci pour votre prise de contact. J’étudie votre contexte et je reviens vers vous sous 24 à 48h ouvrées pour planifier notre échange.
            </p>
            <button wire:click="$set('submitted', false)" type="button" class="mt-7 px-6 py-3 rounded-full bg-white/10 hover:bg-white/20 text-xs font-semibold text-white transition-colors cursor-pointer">
                Envoyer un autre message
            </button>
        </div>
    @else
        <div class="mb-7">
            <h2 class="text-2xl font-semibold text-[#242424] tracking-[-0.025em]">Présentez votre besoin</h2>
            <p class="mt-1 text-xs sm:text-sm text-[#616161]">Tous les champs marqués d’un * sont requis.</p>
        </div>

        <form wire:submit="submit" class="space-y-5">
            <div class="sr-only" aria-hidden="true">
                <label for="contact-website">Ne pas remplir ce champ</label>
                <input id="contact-website" wire:model="website" type="text" tabindex="-1" autocomplete="off">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-[#242424] mb-2">Nom complet *</label>
                    <input wire:model="name" type="text" placeholder="Ex. Jean Dupont" class="w-full rounded-2xl bg-[#f7f7ed] border border-black/10 px-4 py-3.5 text-sm text-[#242424] focus:outline-none focus:border-[#2563eb] transition-colors">
                    @error('name') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#242424] mb-2">Email professionnel *</label>
                    <input wire:model="email" type="email" placeholder="vous@organisation.com" class="w-full rounded-2xl bg-[#f7f7ed] border border-black/10 px-4 py-3.5 text-sm text-[#242424] focus:outline-none focus:border-[#2563eb] transition-colors">
                    @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-[#242424] mb-2">Organisation / Entreprise</label>
                    <input wire:model="organization" type="text" placeholder="Nom de votre structure" class="w-full rounded-2xl bg-[#f7f7ed] border border-black/10 px-4 py-3.5 text-sm text-[#242424] focus:outline-none focus:border-[#2563eb] transition-colors">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#242424] mb-2">Sujet principal *</label>
                    <select wire:model="service_pillar" class="w-full rounded-2xl bg-[#f7f7ed] border border-black/10 px-4 py-3.5 text-sm text-[#242424] focus:outline-none focus:border-[#2563eb] transition-colors">
                        <option>Accompagnement complet</option>
                        <option>SEO, SEA &amp; Acquisition</option>
                        <option>Développement Web WordPress / Drupal</option>
                        <option>ERP &amp; Outil métier Laravel</option>
                        <option>Automatisation, IA &amp; Data</option>
                        <option>Motion Design &amp; Vidéo IA</option>
                        <option>Formations / Atelier équipe</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#242424] mb-2">Budget envisagé</label>
                <select wire:model="budget_range" class="w-full rounded-2xl bg-[#f7f7ed] border border-black/10 px-4 py-3.5 text-sm text-[#242424] focus:outline-none focus:border-[#2563eb] transition-colors">
                    <option>À définir ensemble</option>
                    <option>Moins de 2 000 €</option>
                    <option>2 000 € – 5 000 €</option>
                    <option>5 000 € – 15 000 €</option>
                    <option>Plus de 15 000 €</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#242424] mb-2">Votre contexte &amp; vos objectifs *</label>
                <textarea wire:model="message" rows="5" placeholder="Décrivez brièvement votre situation actuelle, vos enjeux et l’horizon souhaité..." class="w-full rounded-2xl bg-[#f7f7ed] border border-black/10 px-4 py-3.5 text-sm text-[#242424] focus:outline-none focus:border-[#2563eb] transition-colors"></textarea>
                @error('message') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled" class="group w-full sm:w-auto inline-flex items-center justify-center gap-2.5 min-h-[48px] px-8 py-3.5 rounded-full bg-[#0d1118] hover:bg-[#2563eb] text-white text-sm font-semibold shadow-lg transition-all cursor-pointer">
                <span wire:loading.remove class="inline-flex items-center gap-2">
                    <span>Envoyer la demande</span>
                    <x-icon-arrow direction="up-right" class="size-3.5" />
                </span>
                <span wire:loading>Envoi en cours...</span>
            </button>
        </form>
    @endif
</div>
