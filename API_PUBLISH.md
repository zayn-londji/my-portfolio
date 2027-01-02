# API de contenu v1 & Serveur MCP (`zaynlondji.com`)

Ton site Laravel expose une API REST `/api/v1` sécurisée par **Laravel Sanctum** et un serveur **MCP stdio local** (`mcp/zayn-site`) pour piloter directement tes **Médias**, **Articles**, **Réalisations** et **Formations (+ leçons)** depuis Antigravity, Codex ou tout agent IA.

> Par sécurité, **toutes les créations (`POST`) sont enregistrées en brouillon par défaut** (`status: draft`, `publish: false` / `published_at: null`, `is_published: false`).

---

## 1. Générer un token API (scopes granulaires)

Le seeder crée un administrateur uniquement si `ZAYN_ADMIN_PASSWORD` est configuré dans `.env` avec au moins 16 caractères.

```powershell
# Token complet (lecture, brouillons, publication, suppression, upload média)
php artisan zayn:api-token antigravity

# Token brouillons uniquement (recommandé pour un garde-fou maximal : pas de publication ni suppression)
php artisan zayn:api-token antigravity --draft-only

# Token lecture seule
php artisan zayn:api-token antigravity --readonly

# Rotation propre : révoque les anciens tokens portant le même nom avant d’en créer un nouveau
php artisan zayn:api-token antigravity --revoke-existing
```

| Option | Capacités Sanctum attribuées |
| :--- | :--- |
| *(défaut)* | `posts:publish`, `content:read`, `content:write`, `content:publish`, `content:delete`, `media:upload` |
| `--draft-only` | `content:read`, `content:write`, `media:upload` |
| `--readonly` | `content:read` |

Les anciens tokens portant uniquement `posts:publish` continuent de fonctionner sur `/api/v1/posts`, mais n’ont pas accès aux autres ressources.

---

## 2. Endpoints REST `/api/v1`

Tous les endpoints exigent `Authorization: Bearer TON_TOKEN_SANCTUM` et `Accept: application/json`.

### Médiathèque
| Méthode | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/media` | Lister les médias (`type`, `source`, `folder`, `search`, `sort`, `per_page`, `page`) |
| `POST` | `/api/v1/media` | Upload multipart (`file`, `directory`, `optimize_webp=true` par défaut) avec assainissement SVG |
| `DELETE` | `/api/v1/media/{mediaId}` | Supprimer un média uploadé (`source=storage` uniquement ; assets statiques protégés) |

> **Convention chemins d’images** : l’upload retourne à la fois `storage_path` et `relative_url`.
> - Utiliser **`storage_path`** (ex. `blog/covers/mon-visuel.webp`) pour `Post.cover_image` et `Post.og_image` (ainsi que `og_image` des autres modèles).
> - Utiliser **`relative_url`** (ex. `/storage/case-studies/mon-visuel.webp`) pour `CaseStudy.cover_image`, `CaseStudy.gallery[].image` et `Course.cover_image`.

### Articles (`/blog`)
| Méthode | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/posts` | Lister les articles publiés par défaut (`status=published\|draft\|all`, `category`, `is_premium`, `search`, `per_page`) |
| `POST` | `/api/v1/posts` | Créer un article (brouillon par défaut ; tous les champs éditoriaux, FAQ, *En bref*, paywall EUR/XAF, CTA, SEO) |
| `GET` | `/api/v1/posts/{slug}` | Consulter un article (`?include_drafts=1` pour lire un brouillon) + `admin_url` & `seo_summary` |
| `PUT/PATCH` | `/api/v1/posts/{slug}` | Mettre à jour un article (`key_takeaways` et `paywall_benefits` acceptent des chaînes simples ou objets Filament) |
| `DELETE` | `/api/v1/posts/{slug}` | Soft-delete d’un article |

### Réalisations (`/etudes-de-cas`)
| Méthode | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/case-studies` | Lister les études de cas (`status=all\|published\|draft`, `category`, `search`, `per_page`) |
| `POST` | `/api/v1/case-studies` | Créer une étude de cas (brouillon par défaut ; `publish: true` exige `content:publish`) |
| `GET` | `/api/v1/case-studies/{slug}` | Consulter une étude de cas + `admin_url` & `seo_summary` |
| `PUT/PATCH` | `/api/v1/case-studies/{slug}` | Mettre à jour, publier (`publish: true`) ou dépublier (`publish: false`) |
| `DELETE` | `/api/v1/case-studies/{slug}` | Soft-delete d’une étude de cas |

### Formations & Leçons (`/formations`)
| Méthode | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/courses` | Lister les formations avec `lessons_count` (`status=all\|published\|draft`, `level`, `search`, `per_page`) |
| `POST` | `/api/v1/courses` | Créer une formation (brouillon par défaut) + création optionnelle de `lessons` inline |
| `GET` | `/api/v1/courses/{slug}` | Consulter une formation avec ses leçons ordonnées + `admin_url` & `seo_summary` |
| `PUT/PATCH` | `/api/v1/courses/{slug}` | Mettre à jour une formation (publier via `is_published: true`) |
| `DELETE` | `/api/v1/courses/{slug}` | Soft-delete d’une formation |
| `GET` | `/api/v1/courses/{slug}/lessons` | Lister les leçons d’une formation |
| `POST` | `/api/v1/courses/{slug}/lessons` | Ajouter une leçon (ordre auto-incrémenté) |
| `POST` | `/api/v1/courses/{slug}/lessons/reorder` | Réordonner les leçons (`{ "lesson_ids": [3, 1, 2] }`) |
| `GET` | `/api/v1/courses/{slug}/lessons/{lesson}` | Consulter une leçon (isolée à sa formation) |
| `PUT/PATCH` | `/api/v1/courses/{slug}/lessons/{lesson}` | Mettre à jour une leçon |
| `DELETE` | `/api/v1/courses/{slug}/lessons/{lesson}` | Supprimer une leçon |

### Propositions clients (`/proposition/{slug}` — `noindex`)
| Méthode | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/api/v1/proposal-templates` | Lister les modèles métiers (`?include_inactive=1`) |
| `GET` | `/api/v1/proposal-bricks` | Lister les briques réutilisables (`?category=...`) |
| `GET` | `/api/v1/proposal-proofs` | Lister les preuves réutilisables (`?category=...`) |
| `GET` | `/api/v1/proposals` | Lister les propositions (`status`, `is_active`, `search`, `per_page`) |
| `POST` | `/api/v1/proposals` | Créer une proposition (**brouillon & inactive par défaut** ; `template_slug`/`template_id`, `brick_ids`, `proof_ids`, `case_study_ids`, `access_code` hashé) |
| `GET` | `/api/v1/proposals/{slug}` | Consulter une proposition (`public_url`, `preview_url`, `pdf_url`, `admin_url`, `whatsapp_send_url`, 10 dernières réponses ; `access_code_hash` jamais exposé) |
| `PUT/PATCH` | `/api/v1/proposals/{slug}` | Mettre à jour (`append_brick_ids`, `append_proof_ids`, `case_study_ids`, `access_code`, `clear_access_code`) ; activer `is_active: true` ou passer en `ready`/`sent`/`accepted` exige `content:publish` |
| `POST` | `/api/v1/proposals/{slug}/duplicate` | Dupliquer pour un nouveau client (brouillon & inactive par défaut) |
| `DELETE` | `/api/v1/proposals/{slug}` | Soft-delete d’une proposition |

---

## 3. Connecter le serveur MCP local dans Antigravity

Le serveur MCP vit dans `mcp/zayn-site/`. Installer ses dépendances avec Node 22 Laragon :

```powershell
$env:PATH = "C:\laragon\bin\nodejs\node-v22;$env:PATH"
npm.cmd --prefix mcp/zayn-site install
npm.cmd --prefix mcp/zayn-site test
```

Puis ajouter le bloc suivant dans `C:\Users\User\.gemini\config\mcp_config.json` (voir aussi `mcp/zayn-site/mcp_config.example.json`) :

```json
{
  "mcpServers": {
    "zayn-site": {
      "command": "C:\\laragon\\bin\\nodejs\\node-v22\\node.exe",
      "args": ["C:\\laragon\\www\\zaynlondji\\mcp\\zayn-site\\src\\index.mjs"],
      "env": {
        "ZAYN_API_URL": "http://zaynlondji.test",
        "ZAYN_API_TOKEN": "TON_TOKEN_SANCTUM"
      }
    }
  }
}
```

Pour pointer vers la production, remplace simplement `ZAYN_API_URL` par `"https://zaynlondji.com"` et utilise un token généré sur la base de production. **Ne jamais committer un vrai token dans Git.**

### Outils MCP exposés (32)
- **Médias** : `list_media`, `upload_media`, `delete_media`
- **Articles** : `list_posts`, `get_post`, `create_post`, `update_post`, `delete_post`
- **Réalisations** : `list_case_studies`, `get_case_study`, `create_case_study`, `update_case_study`, `delete_case_study`
- **Formations & Leçons** : `list_courses`, `get_course`, `create_course`, `update_course`, `delete_course`, `list_course_lessons`, `create_course_lesson`, `update_course_lesson`, `delete_course_lesson`, `reorder_course_lessons`
- **Propositions clients** : `list_proposal_templates`, `list_proposal_bricks`, `list_proposal_proofs`, `list_proposals`, `get_proposal`, `create_proposal`, `update_proposal`, `duplicate_proposal`, `delete_proposal`
