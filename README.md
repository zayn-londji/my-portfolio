# zaynlondji.com

Plateforme web éditoriale, commerciale et métier de **Zayn LONDJI** — études de cas, présentation des services, blog avec dossiers premium (EUR / XAF), catalogue et espace formations LMS, back-office Filament isolé, API REST Sanctum v1 et serveur MCP local.

---

## Stack technique

- **Backend** : PHP 8.4 · Laravel 13 · Livewire 4.4 · Filament 5.4
- **Auth & API** : Laravel Sanctum 4.5 (scopes granulaires) · Laravel Socialite (Google OAuth)
- **Front-end** : Tailwind CSS v4 · Alpine.js · Vite
- **Base de données** : MySQL
- **Documents** : `mpdf/mpdf` (export PDF 100 % PHP, compatible Coolify sans Chromium) · `phpoffice/phpword` (`.docx`)
- **Connecteur IA / MCP** : Node.js 22+ · `@modelcontextprotocol/sdk` (`mcp/zayn-site`)

---

## Modules principaux

- **Vitrine & Études de cas** : `/`, `/etudes-de-cas`, `/etudes-de-cas/{slug}`, `/services`, `/a-propos`, `/contact` (formulaire Livewire avec honeypot et rate-limiting).
- **Blog éditorial & Dossiers premium** : `/blog`, `/blog/{slug}` — Markdown GFM assaini, encadré *En bref*, sommaire automatique (`H2/H3`), FAQ accordéon (`FAQPage` JSON-LD), paywall double devise **EUR / XAF** (paiement Fapshi / PayPal).
- **Formations LMS & Espace membre** : `/formations`, `/formations/{slug}`, `/mon-espace` — modules et leçons ordonnées, suivi de progression, supports téléchargeables privés, authentification email vérifiée et Google OAuth.
- **Back-office Filament 5 isolé** : URL configurable via la variable `ADMIN_PANEL_PATH` (jamais exposée dans `robots.txt` ni dans le code public). Inclut la gestion des contenus, commandes, leads, **Médiathèque** (images, SVG assainis, vidéos, audio, PDF), **Centre SEO**, **Redirections** et maintenance cache.
- **API REST `/api/v1` & Serveur MCP** : gestion complète des **Médias**, **Articles**, **Réalisations**, **Formations (+ leçons)** et **Propositions clients** avec création en **brouillon par défaut**. Documentation détaillée dans [API_PUBLISH.md](API_PUBLISH.md) et [mcp/zayn-site/README.md](mcp/zayn-site/README.md).
- **Modules privés (`noindex`)** :
  - **Studio de Propositions clients** (`/proposition/{slug}`) : sélecteur d’options, cadrage interactif, capsule vidéo/audio et export PDF natif mPDF.
  - **CV Studio** (`/cv-studio`) : éditeur split-screen, scoring ATS, lettre de motivation assortie, lien de partage sécurisé et exports PDF / Word (`.docx`) / JSON.

---

## Sécurité & SEO

- **Sécurité** : en-têtes HTTP durcis (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`), `Content-Security-Policy-Report-Only`, assainissement SVG strict à l’upload, URL d’administration isolée avec `X-Robots-Tag: noindex`, alertes e-mail sur connexions et échecs admin, filtrage des scans 404 automatisés et tokens Sanctum à privilèges minimaux.
- **SEO technique** : URLs canoniques, Open Graph / Twitter Cards, `@graph` JSON-LD (`WebSite`, `Person`, `ProfessionalService`, `BlogPosting` / `Article` / `HowTo`, `FAQPage`, `Course`, `CreativeWork`), `sitemap.xml` dynamique avec images, `robots.txt` dynamique, `/llms.txt` et gestion des redirections `301` / `302` / `410`.

---

## Installation locale

### Prérequis
- PHP 8.4 (`exif`, `gd`, `intl`, `zip`)
- Composer
- Node.js 22+
- MySQL (ou SQLite pour les tests)

### Étapes
```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configurer les variables clés dans `.env` (ne jamais committer `.env` ni utiliser de valeurs faibles en production) :
- `APP_URL`
- `DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `ZAYN_ADMIN_PASSWORD` (au moins 16 caractères pour le seeder administrateur)
- `ADMIN_PANEL_PATH` (segment URL privé du back-office)
- `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` (optionnel, Google OAuth)

Puis lancer la base, les assets et les tests :
```bash
php artisan migrate --seed
npm install
npm run build
php artisan test
```

> Sous Windows PowerShell avec Laragon, utiliser `npm.cmd` au lieu de `npm`.

---

## Commandes Artisan utiles

```bash
# Générer un token API Sanctum (brouillons + upload média uniquement — recommandé)
php artisan zayn:api-token antigravity --draft-only

# Autres modes disponibles
php artisan zayn:api-token antigravity --readonly
php artisan zayn:api-token antigravity --revoke-existing

# Importer un article ou une étude de cas depuis un fichier Markdown + frontmatter JSON
php artisan zayn:import-post chemin/vers/article.md
php artisan zayn:import-case-study chemin/vers/etude-de-cas.md
```

---

## Serveur MCP local (`mcp/zayn-site`)

Le connecteur MCP stdio permet de piloter les médias, articles, réalisations et formations depuis Antigravity ou tout client MCP compatible :

```bash
cd mcp/zayn-site
npm install
npm test
```

Voir [mcp/zayn-site/README.md](mcp/zayn-site/README.md) pour la configuration `mcp_config.json` (local et production) et la liste des 32 outils exposés.

---

## Déploiement

Le dépôt inclut un `Dockerfile` prêt pour **Coolify** (avec Nginx et génération PDF mPDF intégrée, sans dépendance Chromium / Gotenberg). Pensez à configurer `APP_ENV=production`, `APP_DEBUG=false`, `ADMIN_PANEL_PATH`, la base MySQL et les clés de paiement / mail dans l’environnement de déploiement.
