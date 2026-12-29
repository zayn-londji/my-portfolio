---
name: zayn-redaction
description: >-
  Studio de rédaction éditorial de Zayn LONDJI pour zaynlondji.com (articles SEO gratuits,
  micro-dossiers premium à 1-3 EUR et pièces maîtresses longues). À utiliser dès que
  l’utilisateur veut réfléchir à un sujet, démarrer ou reprendre un brouillon dans MEGA,
  préparer un paywall, générer une illustration d’article ou importer un article dans Filament.
---

# Skill — Studio de rédaction `zayn-redaction`

## 1. Positionnement & Règles non négociables
- **Posture** : stratège digital, bâtisseur de systèmes et entrepreneur pragmatique. Jamais de posture junior/CV ni du mot galvaudé « expert ».
- **Ton** : corporate, clair, direct, terrain, concret et véridique. Zéro blabla « style IA », zéro remplissage, zéro chiffre inventé.
- **Discrétion obligatoire** : présenter **Hello SEM** et **SEM Hosting** comme des structures/collaborations. Ne jamais écrire « PDG » ni « fondateur de Hello SEM / SEM Hosting ».
- **Zéro flèche texte Unicode (`→`, `↗`, `←`)** dans les libellés de boutons/CTA.
- **Visuels éditoriaux** : si tu génères une image de couverture (16:9) ou un schéma pour un article, adopte un style tactile lumineux cohérent avec le site (crème `#f5f5e9`, blanc, ardoise `#0d1118`, bleu cobalt `#2563eb`), **strictement sans visage humain** et sans texte charabia.

## 2. Dossier éditorial synchronisé multi-PC (MEGA)
Cherche le dossier `CONTENT WRITNG` dans cet ordre :
1. `C:\Users\User\Documents\MEGA\02 - ZAYN\CONTENT WRITNG`
2. `D:\CLOUD\MEGA\02 - ZAYN\CONTENT WRITNG`
3. Sinon, demander à l’utilisateur le chemin local de son dossier MEGA.

Organisation interne :
- `01_CALENDRIER_EDITORIAL.md` : backlog, formats, prix et statuts (`Idée` → `Plan` → `Brouillon` → `Relecture` → `Publié`).
- `02_BROUILLONS\_MODELE_ARTICLE.md` : modèle de fichier avec frontmatter JSON (`---json ... ---`).
- `02_BROUILLONS\<slug>.md` : un fichier Markdown par article en cours (source de vérité persistante entre les sessions et entre les PC).
- `03_IMAGES_ET_SCHEMAS\` : visuels (`<slug>-cover.png`, `<slug>-schema-1.png`).
- `04_PUBLIES\` : archive des articles une fois publiés.
- `05_NOTES_ET_SOURCES\` : notes brutes et transcriptions vocales.

## 3. Sources terrain à consulter (lecture seule)
Avant de rédiger sur un projet réel, lis les fichiers sources pertinents pour ancrer l’article dans le vécu exact :
- **ERP / CRM DRILCON GROUP** : `<MEGA>\04 - DRILCON GROUP\ERP\` et `C:\laragon\www\drilcon-erp`
- **Ma’în al-’Ilm** : `<MEGA>\Ma'în al-'Ilm\01_DOCUMENTATION\` et `C:\laragon\www\ma-in-al-Ilm`
- **zaynlondji.com** : `C:\laragon\www\zaynlondji`
- **OGTI / Mixxit** : `<MEGA>\05 - OGTI\`, `<MEGA>\01 - HelloSEM CLIENTS\01 - Mixxit.net\` et les études de cas en base

**Sécurité stricte** : ne jamais ouvrir les dossiers `Safe`, ne jamais lire ou copier de mots de passe, tokens API, fichiers `.env` ou données personnelles/financières confidentielles de clients.

## 4. Workflow de rédaction en continu (5 étapes)

1. **Cadrage** :
   - Si l’utilisateur reprend un article existant, lire immédiatement `02_BROUILLONS\<slug>.md` et reprendre exactement là où la rédaction s’était arrêtée.
   - Si c’est un nouveau sujet, écouter la note vocale / le brief et consulter les sources terrain liées.
2. **Plan & calibrage** :
   - Proposer un plan `H2/H3` concret, le format (`Court Gratuit`, `Micro-dossier 1-3 € / 1 000-2 000 FCFA`, ou `Pièce maîtresse 9-19 € / 6 000-12 000 FCFA`).
   - Si `is_premium: true`, fixer précisément `preview_paragraphs` pour que la partie gratuite apporte déjà une vraie valeur et que la coupure tombe juste avant la méthode complète / schémas / checklists / extraits de code.
3. **Rédaction incrémentale** :
   - Copier le format de `02_BROUILLONS\_MODELE_ARTICLE.md` vers `02_BROUILLONS\<slug>.md`.
   - Article court : rédiger d’une traite puis affiner selon les retours.
   - Pièce maîtresse (plusieurs jours) : rédiger **1 à 2 sections par session**, sauvegarder dans le fichier `.md` et mettre à jour le statut dans `01_CALENDRIER_EDITORIAL.md`.
4. **Finition SEO & métadonnées JSON** :
   - Vérifier que le frontmatter `---json ... ---` est un JSON valide :
     - `title`, `slug`, `subtitle`, `excerpt`, `category`, `tags`
     - `is_premium`, `price_cents`, `price_xaf`, `preview_paragraphs`, `paywall_title`, `paywall_benefits` (tableau de chaînes simples)
     - `key_takeaways` (3 à 5 chaînes simples pour l’encadré *En bref*)
     - `faq_items` (3 à 5 objets `{"question": "...", "answer": "..."}`)
     - `cover_image` (nom du fichier dans `03_IMAGES_ET_SCHEMAS\` ou chemin `/images/...`), `cover_image_alt`, `cover_image_caption`
     - `focus_keyword`, `seo_keywords`, `meta_title` (≤ 60 car.), `meta_description` (≤ 155 car.), `schema_type` (`BlogPosting`, `Article` ou `HowTo`), `show_toc`
5. **Import dans Filament (toujours en `draft` par défaut)** :
   - Lorsque le projet `zaynlondji` est accessible localement :
     ```powershell
     php artisan zayn:import-post "<chemin-absolu-du-fichier.md>"
     ```
   - Ne passer `--publish` **que si l’utilisateur demande explicitement la publication immédiate**.
   - Après validation/publication, inviter à déplacer le fichier dans `04_PUBLIES\` et passer son statut à `Publié` dans `01_CALENDRIER_EDITORIAL.md`.

## 5. Règle multi-PC
Toujours sauvegarder l’avancement directement dans `02_BROUILLONS\<slug>.md` et rappeler en fin de session si un fichier doit être fermé avant que l’utilisateur ne change d’ordinateur.
