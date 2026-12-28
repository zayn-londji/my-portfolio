# Instructions Agent — zaynlondji.com

Avant toute modification, lire **[PROJECT_MEMORY.md](PROJECT_MEMORY.md)** qui contient toute l’architecture, le positionnement, les schémas, l’état d’avancement et la roadmap.

## Règles impératives du projet
1. **Environnement Windows / Laragon** :
   - PHP 8.4 : `D:\laragon\bin\php\php-8.4.26-Win32-vs17-x64`
   - Node 22 : `D:\laragon\bin\nodejs\node-v22` (toujours utiliser `npm.cmd`, jamais `npm` en PowerShell)
   - Base MySQL : `zaynlondji` (user `root`, mot de passe vide)
2. **Design System Kora + Touches Sombres** :
   - Palette : crème `#f5f5e9`, cadres doux `#f7f7ed`, blanc `#ffffff`, sombre `#0d1118` / `#1c1c1c`, accent bleu `#2563eb`.
   - **Jamais de flèches texte Unicode (`→`, `↗`, `←`) dans les boutons ou liens** : utiliser `<x-icon-arrow direction="up-right|right|left" />`.
   - Toujours **mobile-first** avec marges verticales généreuses.
3. **Vérification systématique** :
   - Après toute modification front/CSS/Blade : `npm.cmd run build`, `php artisan view:clear` et `php artisan test --filter=ZaynSiteTest`.
