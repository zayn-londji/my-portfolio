# API de publication 1-clic (Antigravity / Codex)

Ton site Laravel expose une API REST sécurisée par **Laravel Sanctum** pour créer, modifier et publier un article de blog directement depuis **Antigravity**, **Codex** ou tout agent IA.

## 1. Générer un token API

Le seeder crée un administrateur uniquement si `ZAYN_ADMIN_PASSWORD` est configuré dans `.env` avec au moins 16 caractères. Il n’existe pas de mot de passe admin ou membre par défaut.

Dans `D:\laragon\www\zaynlondji`, après avoir configuré cette variable et lancé le seeder :

```powershell
php artisan db:seed
php artisan zayn:api-token antigravity
```

Seuls les administrateurs peuvent générer ces tokens. Chaque token doit porter la capacité `posts:publish`, vérifiée par l’API.

## 2. Publier un article en 1 clic (`POST /api/v1/posts`)

```bash
curl -X POST http://zaynlondji.test/api/v1/posts \
  -H "Authorization: Bearer TON_TOKEN_SANCTUM" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Comment structurer son SEO local en 2026",
    "category": "Stratégie & Acquisition",
    "content_markdown": "## Introduction\n\nContenu en Markdown...",
    "tags": ["SEO", "Google Business"],
    "is_premium": false,
    "price_cents": 0,
    "status": "published",
    "published_via": "antigravity"
  }'
```

### Endpoints disponibles

| Méthode | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/posts` | Lister les articles publiés uniquement (`per_page` limité à 1–100) |
| `POST` | `/api/v1/posts` | Créer / publier un article (gratuit ou premium) |
| `GET` | `/api/v1/posts/{slug}` | Consulter un article publié |
| `PUT/PATCH` | `/api/v1/posts/{slug}` | Mettre à jour un article |
| `DELETE` | `/api/v1/posts/{slug}` | Supprimer un article |
