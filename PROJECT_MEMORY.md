# Mémoire du Projet — zaynlondji.com (Laravel 13 + Livewire 4 + Filament 5)

> Dernière mise à jour : 29 décembre 2026
> Emplacement : `D:\laragon\www\zaynlondji` · URL locale Laragon : `http://zaynlondji.test`
> Base de données : MySQL (`zaynlondji`, user `root`, password vide via Laragon)
> Environnement Windows / Laragon :
> - PHP 8.4 : `D:\laragon\bin\php\php-8.4.26-Win32-vs17-x64`
> - Node 22 : `D:\laragon\bin\nodejs\node-v22` (utiliser `npm.cmd`, pas `npm` en PowerShell)
> - Composer : `D:\laragon\bin\composer`

---

## 1. Positionnement & Identité de Zayn LONDJI

* **Posture** : Stratège digital, bâtisseur de systèmes et entrepreneur — **jamais** de posture junior/CV ni de mot galvaudé « expert ». La crédibilité passe par la qualité des études de cas, des outils livrés et de l’exécution.
* **Ancrage entrepreneurial (mention sobre)** : Fondateur de **Hello SEM** & **SEM Hosting**, **CMO (Directeur Marketing)** chez **DRILCON GROUP** (DRILCON GROUP, DRILCON AQUA, DRILCON HOME), missions internationales (**Mixxit Portugal**, **OGTI Safety Center**, **CUGIT Consulting**, **Marius Feudjio**).
* **Contact réel** : `hello@zaynlondji.com` · LinkedIn `zayn-londji` · GitHub `zaynlondji` · Instagram `zaynlondji`.
* **4 Piliers d’offre** :
  1. **SEO, SEA & Acquisition** (référencement naturel, Google Ads / Meta Ads, Google Business Profile, branding, tracking Data léger / Looker Studio)
  2. **Développement Web WordPress & Outils Métier** (WordPress / Drupal sur mesure + ERP & outils internes Laravel / Livewire)
  3. **Automatisation, IA & Data** (tâches répétitives, marketing automation, workflows n8n/Make, serveurs MCP, APIs IA)
  4. **Motion Design & Production Vidéo IA** (capsules 9:16 & 16:9, direction artistique, sound design)

---

## 2. Règles de Design Non-Négociables (Direction Kora + Touches Sombres)

* **Base visuelle** : Inspirée fidèlement de **Kora** (`paulino237/unpaidui/unpaidui/kora`), adaptée en **multi-pages** avec des blocs sombres stratégiques (`#0d1118` / `#1c1c1c`).
* **Palette** :
  * Fond éditorial crème : `#f5f5e9` · Cadres doux extérieurs : `#f7f7ed` · Cartes : `#ffffff`
  * Noir / Sombre : `#0d1118` et `#1c1c1c`
  * Bleu signature marque (`ZL.`) : `#2563eb` (hover `#1d4ed8`)
* **Typographie** : `Plus Jakarta Sans` (corps & titres éditoriaux, grand `zayn.` du footer en sans géométrique propre) + `Syne` pour le monogramme `ZL.`.
* **Règles strictes demandées par Zayn** :
  * **ZÉRO flèche texte Unicode (`→`, `↗`, `←`) dans les boutons et liens** — toujours utiliser `<x-icon-arrow direction="up-right|right|left" />` (`resources/views/components/icon-arrow.blade.php`) ou des points tactiles.
  * **Mobile-first** systématique (cibles tactiles ≥ 40px, barres horizontales `.no-scrollbar`).
  * **Marges verticales généreuses** (proportions Kora) et **filtres flottants** qui se transforment en dock sombre en bas d’écran au scroll sur `/etudes-de-cas`, `/formations` et `/blog`.
  * **Logos & Assets** :
    * Logos SVG : `public/images/brand/` (copiés depuis `d:\CLOUD\MEGA\02 - ZAYN\ASSETS\ZL SVG`)
    * Vrais mockups clients : `public/images/mockups/` (13 mockups issus de `C:\Users\Zayn\Documents\Websites mockup`)
    * Fonds éditoriaux : `public/images/editorial/` (`hero-backdrop.jpg`, `studio-backdrop.jpg`)
    * Vidéo démo Motion/IA : emplacement prêt dans `public/videos/motion-showreel.mp4`

---

## 3. Architecture Technique Actuelle

### Stack
* **Laravel 13.x**, **Livewire 4.4**, **Filament 5.4**, **Laravel Sanctum 4.5**, **Tailwind CSS v4** (`@tailwindcss/vite`), **Alpine.js** (inclus avec Livewire).
* Animations 60 fps dans `resources/js/app.js` (Hero scroll-scrubbing + Problem Statement mot par mot, comparaison Avant/Après empilée au scroll, barres animées, scroll reveal).

### Pages Front-End Complètes (toutes au standard Kora)
* `/` (`pages/home.blade.php` + 7 partials dans `pages/home-sections/`) : Accueil complet Kora + vrais témoignages de `hello-sem.com` (*Arole Fogue*, *Zagari Gantar Kongnu*, *Marius Feudjio*).
* `/etudes-de-cas` & `/etudes-de-cas/{slug}` : 10 études de cas réelles en base, filtre 2 lignes à droite + dock flottant au scroll + pagination (6/page) + Lightbox plein écran sur les maquettes.
* `/services` : 4 piliers split Kora + lecteur vidéo modal cliquable sur le pilier Motion/IA + accordéon 4 phases.
* `/formations` & `/formations/{slug}` : Catalogue avec filtre flottant + pagination + accordéon des modules.
* `/blog` & `/blog/{slug}` : Livewire temps réel (`BlogIndex`) avec filtre flottant + pagination, barre de progression, couverture/légende, encadré *En bref*, sommaire auto cliquable (`H2/H3`), FAQ accordéon, formation liée / CTA fin d’article, Paywall sombre EUR/XAF, et JSON-LD automatique (`BlogPosting`/`Article`/`HowTo` + `FAQPage`).
* `/a-propos` & `/contact` : Parcours dirigeant (CMO DRILCON GROUP, Hello SEM, SEM Hosting, Mixxit Portugal, OGTI, CUGIT) + formulaire Livewire (`ContactForm` → table `inquiries`).

### Authentification Membres (Google OAuth + Vérification Email + Reset) & Admin Isolé
* **Google OAuth (`laravel/socialite`)** : `app/Http/Controllers/GoogleAuthController.php`, routes `/auth/google/redirect` et `/auth/google/callback`, vars `.env` (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`). Colonnes `users.google_id`, `avatar_url`, `google_linked_at` + `password` nullable.
  * Nouveau compte Google = vérifié & sans mot de passe (`password = null`).
  * Liaison sécurisée anti-pre-hijacking : un compte email **déjà vérifié** conserve son mot de passe (les deux méthodes marchent) ; un compte **non vérifié** voit son mot de passe effacé et ses sessions révoquées lors d’une connexion Google.
  * Gestion depuis `/mon-espace/profil` (lier/dissocier Google, définir un mot de passe local requis avant dissociation, `current_password` exigé si un mot de passe existe déjà).
* **Confirmation email (soft-block) & Mot de passe oublié** :
  * `User` implémente `MustVerifyEmail`, notifications FR (`VerifyMemberEmail`, `ResetMemberPassword`).
  * Un membre non vérifié accède à `/mon-espace` & `/mon-espace/profil` avec bandeau de rappel (`<x-email-verification-banner />`), mais est redirigé vers `/verifier-email` pour les actions sensibles (inscription formation gratuite, téléchargement supports, commandes connectées, Studio CV, changement de mot de passe).
  * Comptes existants & seeders marqués vérifiés par défaut. Achats invités (`FulfillOrderService`) créés sans mot de passe (`password = null`).
* **Back-Office Admin isolé sur URL secrète** : `AdminPanelProvider` utilise `config('app.admin_path')` (`ADMIN_PANEL_PATH` dans `.env`, jamais exposé dans `robots.txt` ni dans le code public). Header `X-Robots-Tag: noindex, nofollow, noarchive` (`AddNoIndexHeader`). `/admin` et `/admin/login` renvoient `404`. Les admins ne peuvent ni se connecter sur `/connexion`, ni utiliser Google OAuth, ni déclencher un reset mot de passe membre.

### Back-Office Filament 5.4 (`/{ADMIN_PANEL_PATH}`)
* Ressources présentes : `CaseStudies`, `Courses`, `Posts`, `Inquiries`, `Orders`, `Users`, `Proposals`, `ProposalTemplates`, `ProposalBricks`, `ProposalProofs`.
* Pages custom : `Centre SEO`, `Cache & Maintenance`, `Conformité légale`, `Réglages du site`, **`Médiathèque`** (`/{ADMIN_PANEL_PATH}/media-library`, groupe `Contenu`, style WordPress : grille/liste, filtres Images/SVG/Vidéos/Audio/PDF, upload multi-fichiers sécurisé, inspecteur avec copie URL/chemin/Markdown, assets `public/images` & `public/videos` protégés en lecture seule).
* **Studio Article enrichi en 5 onglets** (`app/Filament/Resources/Posts/Schemas/PostForm.php`) :
  1. *Rédaction* (titre, slug avec régénération, sous-titre, chapô auto-extractible, MarkdownEditor avec drag-and-drop d’images, indicateurs mots/temps/H2/liens en direct, sommaire auto)
  2. *Points clés, FAQ & CTA* (`key_takeaways`, `faq_items`, `related_course_id`, CTA personnalisé)
  3. *Médias & Classement* (couverture 16:9 avec éditeur, alt SEO, légende, `video_embed_url`, catégorie, tags, à la une)
  4. *Monétisation (Premium)* (paywall EUR + XAF, paragraphes gratuits, titre & bénéfices paywall)
  5. *SEO & Aperçu SERP* (Aperçu Google SERP en temps réel, Score & Checklist SEO live, `focus_keyword`, `seo_keywords`, `schema_type`, canonique, OpenGraph, `noindex`)

### API de Publication IA 1-Clic (Sanctum)
* Endpoints : `GET/POST/PUT/PATCH/DELETE /api/v1/posts` (`app/Http/Controllers/Api/PostApiController.php`)
* Commande token : `php artisan zayn:api-token antigravity` (doc complète dans `API_PUBLISH.md`).

### SEO Technique & Pilotage Filament (`/{ADMIN_PANEL_PATH}`)
* **Service central** : `app/Services/SeoService.php` (URLs canoniques, Open Graph, Twitter Cards, dimensions d’images, `@graph` JSON-LD global `WebSite` + `Person` + `ProfessionalService`, `FAQPage`, `BreadcrumbList`, `sitemap.xml` avec images, `robots.txt` dynamique, `/llms.txt`, audit SEO temps réel).
* **Contrôleur & Routes SEO** : `GET /sitemap.xml`, `GET /robots.txt` (fichier statique `public/robots.txt` supprimé), `GET /llms.txt`, `GET /site.webmanifest`.
* **Redirections SEO** : table `redirects` + modèle `app/Models/Redirect.php` + middleware `app/Http/Middleware/HandleSeoRedirects.php` (301/302/410 + compteur de hits).
* **Panel Filament (groupe `SEO`)** : `Centre SEO` (`app/Filament/Pages/SeoManager.php` : audit santé SEO, SERP pages fixes, OG/vérifications Search Console & Bing, prévisualisation `@graph` JSON-LD, crawl & bots IA) + ressource `Redirections` (`RedirectResource`) + onglet **SEO & Aperçu SERP** sur `PostForm`, `CaseStudyForm` et `CourseForm` + badges `Index`/`Noindex` dans les tableaux.
* **Performance médias** : conversion des PNG/JPG éditoriaux, mockups et portraits en **WebP** optimisés + assets de marque (`og-default.png` 1200×630, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`) + attributs `width`/`height`/`loading="lazy"`/`decoding="async"` (et `fetchpriority="high"` sur les visuels hero).

### Tests
* `php artisan test --filter=ZaynSiteTest` → **6 tests / 36 assertions passés**.

### Module Privé — CV Studio (Phases 1 & 2)
* **Strictement privé** (`noindex, nofollow, noarchive` via `EnsureCvStudioAccess` + `ResumePolicy`, absent des menus publics & `sitemap.xml`, photos stockées sur disque privé `local` sous `cv-photos/{user_id}/`).
* **Activation par membre** dans Filament (`Users` → colonnes `cv_studio_enabled`, `cv_studio_max_resumes`, `cv_studio_expires_at`, toggle 1-clic dans `UsersTable`). Admins toujours en accès illimité.
* **Ressource Back-Office** : groupe `CV Studio` → `ResumeResource` (`app/Filament/Resources/Resumes/`), actions *Ouvrir le Studio*, *PDF*, *Word (.docx)*, *JSON*, *Dupliquer*, *Importer JSON*.
* **Éditeur Split-Screen Livewire 4** (`app/Livewire/CvStudioEditor.php`, route `/cv-studio/{resume:uuid}`) + hub membre (`/mon-espace/cv`, bloc sur `/mon-espace` affiché uniquement si autorisé) : autosave silencieux, drag & drop sections + flèches + saut de page volontaire (`P.2`), 13 types de sections, **9 templates interchangeables** (`timeline-ribbon`, `organic-timeline`, `harvard-ats`, `executive`, `modern-left`, `modern-right`, `swiss-grid`, `kora-editorial`, `tech-compact`), séparation typographique avancée (`divider_style`, `section_gap`, `item_gap`), adaptation automatique avec/sans photo (zéro espace vide), continuité multi-pages des barres latérales en PDF, indicateur live de nombre de pages & repère *Fin Page 1*, import 1-clic des `CaseStudy` réservé Admin.
* **Outils Pro (Phase 2 — 100 % PHP sans IA)** :
  * **Score Qualité & Matcher ATS** (`CvAtsAnalyzerService` : score `/100`, 6 critères, verbes d’action & KPIs, détection trous chronologiques, matcher d’offre FR/EN).
  * **Lettre de motivation assortie** (`resume_cover_letters` + `ResumeCoverLetter`, aperçu live A4 + export **PDF Lettre** & **Pack PDF Duo CV + Lettre** fusionné via FPDI).
  * **Export Word editable (`.docx`)** (`phpoffice/phpword:^1.4`, `CvDocxExportService`).
  * **Snapshots & Bibliothèque CV Maître** (`resume_snapshots` + `ResumeSnapshot` : sauvegarde nommée, restauration avec backup auto, clonage de sections/items depuis un CV Maître).
  * **Lien de partage privé sécurisé** (`CvPublicShareController`, `/cv/partage/{token}` : désactivé par défaut, `noindex`, mot de passe hashé & expiration optionnels, toggle téléchargement PDF, compteurs vues/téléchargements).
* **Export PDF natif `mPDF` 100 % PHP (Coolify-ready)** (`mpdf/mpdf:^8.3`, `config/cv.php`, `app/Services/Cv/CvPdfExportService.php`, vues dédiées `resources/views/cv/mpdf/`) : même architecture éprouvée que `drilcon-erp`, zéro Chromium / Gotenberg requis sur Coolify, tableaux fluides, conversion auto WebP→PNG, continuité multi-pages des barres latérales par fond SVG `@page`. Fallback optionnel `print` (`/cv-studio/{uuid}/imprimer?auto=1`), `gotenberg` ou `chromium` toujours supportés. Exports `.json` (`zayn-cv/v1` + import JSON Resume) et `.txt` ATS inclus.

### Module Privé — Studio de Propositions Stratégiques Clients (Phases 1, 2 & 3)
* **Strictement privé** (`/proposition/{slug}`, header + meta `noindex, nofollow, noarchive` via `NoIndexProposalResponses`, `Disallow: /proposition` dans `SeoService::robotsTxt()`, exclu de `sitemap.xml` et `TrackingService`). Lien **direct sans code d’accès par défaut** (zéro friction WhatsApp), avec option code d’accès et/ou expiration par proposition. Numéro WhatsApp par défaut : `SiteSetting::get('whatsapp_number')`.
* **Modèles & données** : `proposal_bricks`, `proposal_templates`, `proposals`, `case_study_proposal`, `proposal_responses`, `proposal_events` + seeder idempotent `ProposalStudioSeeder` (7 briques d’offres + 4 templates métiers : BTP, Commerce/Pagnes & Mode, Services/Cabinet, PME Locale).
* **Back-office Filament 5** (groupe `Propositions`) : `ProposalResource` (formulaire studio en 6 onglets, pré-remplissage 1-clic depuis template, insertion brique + questions auto, capsule vidéo/audio d’intro, options budgétaires FCFA/EUR, toggles PDF/alertes, actions *Prévisualiser*, *PDF*, *Envoyer sur WhatsApp*, *Dupliquer*, *Convertir en dossier CRM*), `ProposalTemplateResource`, `ProposalBrickResource` + widget Dashboard `ActiveProposalsWidget`.
* **Front Kora mobile-first & Livewire 4** : Hero sombre avec capsule vidéo/audio (`introMedia()` : YouTube/Vimeo/Loom facade légère, MP4, MP3/M4A/OGG/WAV), sélecteur interactif de briques optionnelles (`ProposalBrickSelector`) synchronisé avec le cadrage (`ProposalFeedbackForm`) et le message WhatsApp pré-rempli, **export PDF Kora natif `mPDF`** (`/proposition/{slug}/pdf`), **alertes e-mail anti-spam** (`ProposalActivityAlertMail` à la 1re ouverture & sur réponse cadrage), et **conversion 1-clic idempotente** en `Inquiry` qualifiée.
* **Tests** : `php artisan test --filter=ProposalStudioTest` (18 tests Feature PHPUnit).

---

## 4. Pistes d’Amélioration Prioritaires (Prochain Chat)

1. **Affichage de la vidéo associée (`video_embed_url`)** sur `/blog/{slug}` (YouTube / Vimeo / MP4) et dépôt de la vraie démo `public/videos/motion-showreel.mp4` + vrai portrait de Zayn (remplacer les avatars initiales `ZL` et les photos génériques restantes).
2. **Aperçu en direct d’un brouillon depuis Filament** : bouton *« Prévisualiser »* sur `EditPost` ouvrant l’article en mode preview sécurisé avant publication.
3. **Finalisation Tunnel d’achat & Paiement réel** : brancher les webhooks Stripe (EUR) et Mobile Money (CinetPay / NotchPay / PayUnit en XAF) directement sur le Paywall Blog & les Formations + e-mails transactionnels automatiques.
4. **Enrichissement des autres formulaires Filament** : widget dashboard SEO avancé / stats de vues et redirections les plus appelées.
5. **Enrichissement des autres formulaires Filament** : appliquer le même niveau de studio (aperçu, onglets, SEO) à `CaseStudyForm` et `CourseForm` + widget dashboard Filament (vues, commandes, leads récents).
6. **Newsletter fonctionnelle** : relier le champ email du footer à une vraie table `subscribers` (ou webhook Mautic/Brevo) au lieu d’une simple redirection vers `/contact`.
