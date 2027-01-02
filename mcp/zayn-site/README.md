# zayn-site-mcp

Serveur **MCP stdio** léger permettant de piloter les **Médias**, **Articles**, **Réalisations** et **Formations (+ leçons)** de `zaynlondji.com` via l’API REST Sanctum `/api/v1` — directement depuis Antigravity, Cursor, Claude Desktop ou tout client MCP compatible.

> Par sécurité, toutes les créations (`create_*`) sont enregistrées en **brouillon par défaut**.

---

## Prérequis

- **Node.js 22+**
- Un token Sanctum généré depuis `zaynlondji.com` (recommandé : 1 token dédié par ordinateur) :

```bash
# Garde-fou maximal : lecture, brouillons et upload média uniquement
php artisan zayn:api-token antigravity-pc1 --draft-only

# Autres modes disponibles
php artisan zayn:api-token antigravity-pc1 --readonly
php artisan zayn:api-token antigravity-pc1 --revoke-existing
```

---

## Installation & tests

```bash
cd mcp/zayn-site
npm install
npm test
```

> Sous Windows PowerShell avec Laragon, utiliser `npm.cmd` au lieu de `npm`.

---

## Configuration (`mcp_config.json`)

Voir aussi [mcp_config.example.json](mcp_config.example.json).

### Exemple local (`http://zaynlondji.test`)
```json
{
  "mcpServers": {
    "zayn-site": {
      "command": "C:\\laragon\\bin\\nodejs\\node-v22\\node.exe",
      "args": ["C:\\laragon\\www\\zaynlondji\\mcp\\zayn-site\\src\\index.mjs"],
      "env": {
        "ZAYN_API_URL": "http://zaynlondji.test",
        "ZAYN_API_TOKEN": "REMPLACER_PAR_TON_TOKEN_SANCTUM"
      }
    }
  }
}
```

### Exemple production (`https://zaynlondji.com`)
Remplace simplement `ZAYN_API_URL` par `"https://zaynlondji.com"` et utilise un token généré sur la base de production.

### Utilisation sur un autre ordinateur (`npx`)
Si ce dossier est publié dans un dépôt GitHub dédié (sans aucun secret), n’importe quel poste équipé de Node 22+ peut le lancer sans cloner le site Laravel :

```json
{
  "mcpServers": {
    "zayn-site": {
      "command": "npx",
      "args": ["-y", "github:zayn-londji/zayn-site-mcp"],
      "env": {
        "ZAYN_API_URL": "https://zaynlondji.com",
        "ZAYN_API_TOKEN": "TON_TOKEN_DE_CE_PC"
      }
    }
  }
}
```

### Variables d’environnement

| Variable | Obligatoire | Défaut | Description |
| :--- | :--- | :--- | :--- |
| `ZAYN_API_URL` | Non | `http://zaynlondji.test` | URL racine du site Laravel |
| `ZAYN_API_TOKEN` | Oui | — | Bearer token Sanctum |
| `ZAYN_API_TIMEOUT_MS` | Non | `30000` | Timeout des requêtes HTTP (ms) |

---

## Outils MCP exposés (32)

### Médiathèque (3)
- `list_media` : lister et filtrer les médias (`type`, `source`, `folder`, `search`, `sort`, pagination).
- `upload_media` : uploader un fichier local avec conversion WebP optionnelle (`optimize_webp=true` par défaut) et assainissement SVG.
  - Utiliser `storage_path` pour `Post.cover_image` / `og_image`.
  - Utiliser `relative_url` pour `CaseStudy.cover_image`, `CaseStudy.gallery[].image` et `Course.cover_image`.
- `delete_media` : supprimer un fichier uploadé (`source=storage` uniquement ; les assets statiques du site sont protégés).

### Articles de blog (5)
- `list_posts`, `get_post`, `create_post` *(brouillon par défaut)*, `update_post`, `delete_post` *(soft-delete)*.

### Réalisations / Études de cas (5)
- `list_case_studies`, `get_case_study`, `create_case_study` *(brouillon par défaut)*, `update_case_study`, `delete_case_study` *(soft-delete)*.

### Formations & Leçons (10)
- `list_courses`, `get_course`, `create_course` *(brouillon par défaut, leçons inline possibles)*, `update_course`, `delete_course` *(soft-delete)*.
- `list_course_lessons`, `create_course_lesson`, `update_course_lesson`, `delete_course_lesson`, `reorder_course_lessons`.

### Propositions clients (9)
- `list_proposal_templates`, `list_proposal_bricks`, `list_proposal_proofs`.
- `list_proposals`, `get_proposal`, `create_proposal` *(brouillon & inactive par défaut)*, `update_proposal`, `duplicate_proposal`, `delete_proposal` *(soft-delete)*.

---

## Sécurité multi-PC

- Crée **1 token Sanctum par machine** pour pouvoir tracer et révoquer un poste individuellement.
- **Ne jamais committer** un vrai token dans Git ni le synchroniser dans un dossier partagé non chiffré : il reste uniquement dans le `mcp_config.json` local de chaque ordinateur.
- Utilise `--draft-only` par défaut si tu souhaites conserver une validation manuelle finale dans Filament avant mise en ligne.
