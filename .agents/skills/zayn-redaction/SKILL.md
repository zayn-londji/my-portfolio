---
name: zayn-redaction
description: >-
  Studio de rédaction éditorial de Zayn LONDJI pour zaynlondji.com (articles SEO gratuits,
  micro-dossiers premium à 1-3 EUR et pièces maîtresses longues). À utiliser dès que
  l’utilisateur veut réfléchir à un sujet, démarrer ou reprendre un brouillon dans MEGA,
  préparer un paywall, générer une illustration d’article, exporter vers Google Docs/Sheets
  ou importer un article dans Filament.
---

# Skill — Studio de rédaction `zayn-redaction`

## 1. Positionnement & Règles non négociables
- **Posture** : stratège digital, bâtisseur de systèmes et entrepreneur pragmatique. Jamais de posture junior/CV ni du mot galvaudé « expert ».
- **Ton** : corporate, clair, direct, terrain, concret et véridique. Zéro blabla « style IA », zéro remplissage, zéro chiffre inventé.
- **Exigence « Remarquable » (plume éditoriale, zéro copier-coller IA)** : chaque titre H1, chaque sous-titre H2 et chaque accroche sociale doit créer une tension réelle, un contre-pied ou une scène qui donne envie de comprendre (*« Tiens, c’est intéressant ça »*). Bannir les titres plats de blog générique (*« Pourquoi X est important »*, *« Guide complet de… »*, *« Étape 0 : vérifier que… »*) et les tics de prose IA (*« Dans un monde de plus en plus digitalisé »*, *« Force est de constater »*, *« Il est essentiel de »*, *« En conclusion »*, *« Un véritable levier »*). Viser un français vivant, rythmé, direct et limpide (compréhensible du débutant au dirigeant — remarquable signifie juste et marquant, jamais compliqué).
- **Discrétion obligatoire** : présenter **Hello SEM** et **SEM Hosting** comme des structures/collaborations. Ne jamais écrire « PDG » ni « fondateur de Hello SEM / SEM Hosting ».
- **Zéro flèche texte Unicode (`→`, `↗`, `←`)** dans les libellés de boutons/CTA.
- **Visuels éditoriaux** : pour le site (`16:9`), adopter un style tactile lumineux cohérent avec la charte (crème `#f5f5e9`, blanc, ardoise `#0d1118`, bleu cobalt `#2563eb`), **strictement sans visage humain et sans texte**. Pour les réseaux sociaux (LinkedIn/Facebook), appliquer le pack de 6 prompts visuels défini à l’étape 7 (toujours sans visage humain ni texte charabia).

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
- `05_NOTES_ET_SOURCES\` : `_PROMPT_VEILLE_IA.md`, `_MODELE_SOURCES.md`, et un fichier `<slug>-sources.md` par article (notes brutes, transcriptions vocales et retours de veille multi-IA).
- `06_DIFFUSION_RS\` : un fichier `<slug>-rs.md` par article (kit de diffusion LinkedIn et Facebook ; TikTok en stand-by sur demande, séparé du brouillon pour garder l’import/copier-coller Filament propre).

## 3. Sources terrain à consulter (lecture seule)
Avant de rédiger sur un projet réel, lis les fichiers sources pertinents pour ancrer l’article dans le vécu exact :
- **ERP / CRM DRILCON GROUP** : `<MEGA>\04 - DRILCON GROUP\ERP\` et `C:\laragon\www\drilcon-erp`
- **Ma’în al-’Ilm** : `<MEGA>\Ma'în al-'Ilm\01_DOCUMENTATION\` et `C:\laragon\www\ma-in-al-Ilm`
- **zaynlondji.com** : `C:\laragon\www\zaynlondji`
- **OGTI / Mixxit** : `<MEGA>\05 - OGTI\`, `<MEGA>\01 - HelloSEM CLIENTS\01 - Mixxit.net\` et les études de cas en base

**Sécurité stricte** : ne jamais ouvrir les dossiers `Safe`, ne jamais lire ou copier de mots de passe, tokens API, fichiers `.env` ou données personnelles/financières confidentielles de clients — et ne jamais les coller dans une IA externe ni les enregistrer dans `05_NOTES_ET_SOURCES\`.

## 4. Workflow de rédaction en continu (7 étapes)

1. **Cadrage** :
   - Si l’utilisateur reprend un article existant, lire immédiatement `02_BROUILLONS\<slug>.md` et reprendre exactement là où la rédaction s’était arrêtée.
   - Si c’est un nouveau sujet, écouter la note vocale / le brief et consulter les sources terrain liées.
2. **Veille multi-IA & triangulation** :
   - Recommandée pour les sujets sensibles à l’actualité, les articles SEO concurrentiels, les micro-dossiers et les pièces maîtresses ; optionnelle pour un retour d’expérience 100 % interne.
   - Si `05_NOTES_ET_SOURCES\<slug>-sources.md` existe, le lire **avant** de proposer le plan, compléter/valider la section *Synthèse de triangulation* (**à garder** = actualité pertinente, **à écarter** = clichés/consensus générique, **valeur ajoutée terrain** = ce que le vécu de Zayn enrichit ou contredit), et faire une vérification web rapide (`search_web`) sur les 2–3 faits, dates ou chiffres externes clés avant de les intégrer (zéro statistique non vérifiée).
   - Si l’utilisateur n’a pas encore interrogé d’IA externes, lui rappeler `05_NOTES_ET_SOURCES\_PROMPT_VEILLE_IA.md` (ou proposer une vérification web express d’actualité directement dans Antigravity s’il veut avancer vite).
3. **Plan & calibrage** :
   - Proposer un plan `H2/H3` concret (nourri par la triangulation et le terrain), le format (`Court Gratuit`, `Micro-dossier 1-3 € / 1 000-2 000 FCFA`, ou `Pièce maîtresse 9-19 € / 6 000-12 000 FCFA`).
   - Si `is_premium: true`, fixer précisément `preview_paragraphs` pour que la partie gratuite apporte déjà une vraie valeur et que la coupure tombe juste avant la méthode complète / schémas / checklists / extraits de code.
4. **Rédaction incrémentale** :
   - Copier le format de `02_BROUILLONS\_MODELE_ARTICLE.md` vers `02_BROUILLONS\<slug>.md`.
   - Article court : rédiger d’une traite puis affiner selon les retours.
   - Pièce maîtresse (plusieurs jours) : rédiger **1 à 2 sections par session**, sauvegarder dans le fichier `.md` et mettre à jour le statut dans `01_CALENDRIER_EDITORIAL.md`.
5. **Finition SEO & métadonnées JSON** :
   - Vérifier que le frontmatter `---json ... ---` est un JSON valide :
     - `title`, `slug`, `subtitle`, `excerpt`, `category`, `tags`
     - `is_premium`, `price_cents`, `price_xaf`, `preview_paragraphs`, `paywall_title`, `paywall_benefits` (tableau de chaînes simples)
     - `key_takeaways` (3 à 5 chaînes simples pour l’encadré *En bref*)
     - `faq_items` (3 à 5 objets `{"question": "...", "answer": "..."}`)
     - `cover_image` (nom du fichier dans `03_IMAGES_ET_SCHEMAS\` ou chemin `/images/...`), `cover_image_alt`, `cover_image_caption`
     - `focus_keyword`, `seo_keywords`, `meta_title` (≤ 60 car.), `meta_description` (≤ 155 car.), `schema_type` (`BlogPosting`, `Article` ou `HowTo`), `show_toc`
6. **Import dans Filament (toujours en `draft` par défaut)** :
   - Depuis `C:\laragon\www\zaynlondji` (avec PHP 8.4 Laragon dans le `PATH`) :
     ```powershell
     php artisan zayn:import-post "<chemin-absolu-du-fichier.md>"
     ```
   - Ne passer `--publish` **que si l’utilisateur demande explicitement la publication immédiate**.
   - Après validation/publication, inviter à déplacer le fichier dans `04_PUBLIES\` et passer son statut à `Publié` dans `01_CALENDRIER_EDITORIAL.md`.
7. **Kit de diffusion Réseaux Sociaux (`06_DIFFUSION_RS\<slug>-rs.md`)** :
   - Générer automatiquement un fichier `06_DIFFUSION_RS\<slug>-rs.md` à la fin de chaque article (lien cible : `https://zaynlondji.com/blog/<slug>`), avec les corps de posts en **texte brut prêt à coller (zéro astérisque Markdown `**` / `*`)**, calibré par défaut pour les 2 canaux actifs :
     - **LinkedIn** : 1 post principal (Jour J) avec accroche forte en 2 lignes + texte prêt pour le 1er commentaire avec lien, et 1 post relance (J+5 à J+7) sur un 2e angle tiré de l’article.
     - **Facebook (Page / Profil)** : ton direct, accessible et concret (scènes du quotidien), pensé pour susciter des réactions + lien vers l’article.
     - **TikTok / vidéo (en stand-by)** : ne pas générer par défaut, uniquement sur demande explicite de l’utilisateur. **Règle non négociable** si réactivé : **strictement zéro musique** (voix et/ou effets sonores discrets uniquement).
   - **Pack obligatoire de 6 prompts visuels** à la fin de chaque `06_DIFFUSION_RS\<slug>-rs.md` (strictement sans visage humain ni texte charabia) :
     - **1 prompt Site (`16:9`)** : tactile éditorial sobre aux couleurs de `zaynlondji.com` (`#f5f5e9`, blanc, `#0d1118`, `#2563eb`), **strictement sans texte**.
     - **3 prompts LinkedIn (`4:5` vertical, au choix pour varier entre Jour J et relance)** — chacun doit **intégrer directement la micro-accroche française (3 à 6 mots max, entre guillemets exacts avec accents) à l’intérieur du prompt, en précisant son positionnement exact (ex. tiers supérieur libre, alignement, marge), sa typographie sobre et son contraste couleur (`#0d1118` sur fond clair ou `#fffffa` sur fond sombre), avec interdiction stricte de tout autre texte ou charabia ailleurs sur l’image** :
       1. *Style 1 — Illustration éditoriale conceptuelle (façon The Economist / HBR)* : métaphore paradoxale qui fait réfléchir.
       2. *Style 2 — Photo minimaliste d’objets réels en tension* : nature morte d’architecte, lumière cinéma, grain authentique.
       3. *Style 3 — Croquis conceptuel au trait d’encre* : dessin architectural minimaliste sur papier crème `#f5f5e9` + une ligne bleu cobalt `#2563eb`.
     - **2 prompts Facebook (`1:1` carré, au choix)** — même règle : **micro-accroche française intégrée directement dans le prompt avec son positionnement exact, sa typographie et son contraste couleur**, et interdiction stricte de tout autre texte ailleurs :
       1. *Style A — Scène concrète chaleureuse* : diorama lumineux lisible en 1 seconde.
       2. *Style B — Photo réaliste d’objet / scène du quotidien* : contraste naturel sans look IA plastique.
   - Pour les contenus `is_premium: true`, mettre en avant le problème concret résolu et la valeur de la partie gratuite, sans ton vendeur agressif.
   - Respecter toutes les règles de la section 1 (zéro blabla IA, zéro « expert », zéro flèche Unicode dans les CTA, discrétion Hello SEM / SEM Hosting).

## 5. Mise en forme éditoriale & livrable Markdown prêt à coller (Filament en ligne)
Le site applique automatiquement le style Kora (`.article-prose`) au Markdown GFM standard : **jamais de HTML brut** (`html_input: strip` côté serveur) et **jamais de `# H1`** dans le corps de l’article (le titre H1 est déjà affiché dans le hero).

Rythme visuel recommandé (sobre et lisible, sans surcharge) :
- **Hiérarchie claire** : sections `##` / `###` bien découpées et paragraphes courts (3 à 4 lignes max).
- **1 à 2 encadrés max par article** via `> **À retenir :** ...` ou `> **Point de vigilance :** ...` pour faire ressortir une idée clé ou casser un bloc dense.
- **1 tableau comparatif Markdown (`| ... |`)** uniquement lorsqu’il clarifie vraiment un arbitrage (outils, approches, budgets).
- **Checklists `- [ ] ...`** pour les diagnostics rapides ou plans d’action (rendues automatiquement en carte crème `#f7f7ed` avec cases bleues `#2563eb`, sans double puce).
- **Vrais liens Markdown `[texte naturel](/url)`** pour tout maillage interne (`/etudes-de-cas/...`, `/services`, `/contact`, `/blog/...`). Ne jamais écrire « cette étude de cas » ou « me contacter ici » sans le vrai lien `[...](...)`.
- **Gras ciblé (`**...**`)** uniquement sur les notions clés ou l’amorce d’une puce, pour garder un confort de lecture élevé.

**Livrable final pour l’éditeur Filament en ligne** :
- Conserver le fichier complet avec frontmatter `---json ... ---` dans `02_BROUILLONS\<slug>.md` (source de vérité MEGA pour archivage et import CLI éventuel).
- Générer / fournir aussi un Markdown **corps seul** dans `02_BROUILLONS\<slug>-filament.md` (sans frontmatter et sans `# H1`) prêt à être copié-collé directement dans l’éditeur en ligne de Filament, accompagné d’un récapitulatif compact des champs à renseigner : `Titre`, `Slug`, `Sous-titre`, `Chapô`, `Catégorie`, `Tags`, `En bref`, `FAQ`, `Meta Title`, `Meta Description`, `Mot-clé cible`, `Alt & Légende de couverture`.

## 6. Google Docs & Google Sheets (optionnel)
- **Google Docs** (`gdocs` / `gdrive`) : si l’utilisateur veut relire, annoter sur téléphone/bureau ou partager un brouillon ou un dossier long, synchroniser le texte depuis `02_BROUILLONS\<slug>.md` vers un Google Doc tout en gardant le `.md` MEGA comme source d’import propre pour Filament.
- **Google Sheets** (`gsheets` si installé) : utile pour tenir un tableau de bord éditorial (suivi des mots-clés SEO, statuts, prix EUR/XAF, performances ou idées de sujets) en complément de `01_CALENDRIER_EDITORIAL.md`.

## 7. Règle multi-PC
Toujours sauvegarder l’avancement directement dans `02_BROUILLONS\<slug>.md` et rappeler en fin de session si un fichier doit être fermé avant que l’utilisateur ne change d’ordinateur.
