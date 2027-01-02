<?php

use App\Models\CaseStudy;
use App\Models\Post;
use App\Models\User;
use App\Services\ContentSeoAnalyzer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Artisan::command('zayn:api-token {name=antigravity} {--draft-only : Autorise uniquement la lecture, les brouillons et l’upload média (sans publication ni suppression)} {--readonly : Autorise uniquement la lecture} {--revoke-existing : Révoque les anciens tokens portant le même nom}', function (string $name) {
    $user = User::query()
        ->where('email', 'contact@zaynlondji.com')
        ->where('is_admin', true)
        ->first()
        ?? User::query()->where('is_admin', true)->orderBy('id')->first();

    if (! $user) {
        $this->error('Aucun administrateur trouvé. Lancez php artisan db:seed après avoir configuré ZAYN_ADMIN_PASSWORD.');

        return 1;
    }

    if ($this->option('readonly') && $this->option('draft-only')) {
        $this->error('Utilisez soit --readonly, soit --draft-only, pas les deux en même temps.');

        return 1;
    }

    $abilities = match (true) {
        (bool) $this->option('readonly') => ['content:read'],
        (bool) $this->option('draft-only') => ['content:read', 'content:write', 'media:upload'],
        default => [
            'posts:publish',
            'content:read',
            'content:write',
            'content:publish',
            'content:delete',
            'media:upload',
        ],
    };

    if ($this->option('revoke-existing')) {
        $revoked = $user->tokens()->where('name', $name)->delete();
        if ($revoked > 0) {
            $this->warn("{$revoked} ancien(s) token(s) [{$name}] révoqué(s).");
        }
    }

    $token = $user->createToken($name, $abilities)->plainTextToken;
    $this->info("Token Sanctum créé pour [{$name}] :");
    $this->line('Permissions : '.implode(', ', $abilities));
    $this->line($token);

    return 0;
})->purpose('Génère un Bearer token API (full, --draft-only ou --readonly) pour piloter le contenu depuis Antigravity / MCP');

Artisan::command('zayn:import-post {file} {--publish : Publier immédiatement l’article au lieu de le laisser en brouillon}', function (string $file) {
    if (! is_file($file)) {
        $this->error("Fichier introuvable : {$file}");

        return 1;
    }

    $raw = file_get_contents($file);
    if ($raw === false) {
        $this->error("Impossible de lire le fichier : {$file}");

        return 1;
    }

    // Strip UTF-8 BOM if present
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;

    $meta = [];
    $markdown = trim($raw);

    if (preg_match('/\A---(?:json)?\s*\R(\{.*?\})\s*\R---\s*(?:\R(.*))?\z/s', $raw, $matches) === 1) {
        $decoded = json_decode($matches[1], true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            $this->error('Frontmatter JSON invalide : '.json_last_error_msg());

            return 1;
        }
        $meta = $decoded;
        $markdown = trim((string) ($matches[2] ?? ''));
    }

    $title = trim((string) ($meta['title'] ?? ''));
    if ($title === '') {
        $this->error('Le champ "title" est obligatoire dans le frontmatter JSON.');

        return 1;
    }

    if ($markdown === '') {
        $this->error('Le corps Markdown de l’article est vide.');

        return 1;
    }

    $slug = Str::slug((string) ($meta['slug'] ?? $title)) ?: 'article';
    $plain = trim(strip_tags(preg_replace('/[#*_`>~]+/u', ' ', $markdown) ?? $markdown));
    $wordCount = $plain === '' ? 0 : count(preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: []);
    $readingMinutes = isset($meta['reading_time_minutes']) && (int) $meta['reading_time_minutes'] > 0
        ? (int) $meta['reading_time_minutes']
        : max(1, (int) ceil($wordCount / 200));

    $normalizeStrings = static function (mixed $items, string $objectKey): array {
        if (! is_array($items)) {
            return [];
        }

        $result = [];
        foreach ($items as $item) {
            if (is_string($item) && trim($item) !== '') {
                $result[] = trim($item);
            } elseif (is_array($item) && isset($item[$objectKey]) && trim((string) $item[$objectKey]) !== '') {
                $result[] = trim((string) $item[$objectKey]);
            }
        }

        return $result;
    };

    $faqItems = [];
    foreach ((array) ($meta['faq_items'] ?? []) as $row) {
        if (is_array($row) && trim((string) ($row['question'] ?? '')) !== '' && trim((string) ($row['answer'] ?? '')) !== '') {
            $faqItems[] = [
                'question' => trim((string) $row['question']),
                'answer' => trim((string) $row['answer']),
            ];
        }
    }

    $coverImage = isset($meta['cover_image']) ? trim((string) $meta['cover_image']) : null;
    if ($coverImage === '') {
        $coverImage = null;
    }

    if ($coverImage !== null && ! preg_match('#^(?:https?://|/images/|images/|blog/)#i', $coverImage)) {
        $candidate = null;
        if (is_file($coverImage)) {
            $candidate = $coverImage;
        } else {
            $siblingPath = dirname($file).DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'03_IMAGES_ET_SCHEMAS'.DIRECTORY_SEPARATOR.basename($coverImage);
            $sameDirPath = dirname($file).DIRECTORY_SEPARATOR.$coverImage;
            if (is_file($siblingPath)) {
                $candidate = $siblingPath;
            } elseif (is_file($sameDirPath)) {
                $candidate = $sameDirPath;
            }
        }

        if ($candidate !== null) {
            $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $this->error("Extension d’image non autorisée : .{$ext} (autorisées : jpg, jpeg, png, webp).");

                return 1;
            }
            $contents = file_get_contents($candidate);
            if ($contents !== false) {
                $dest = "blog/covers/{$slug}.{$ext}";
                Storage::disk('public')->put($dest, $contents);
                $coverImage = $dest;
            }
        } else {
            $this->warn("Image de couverture introuvable localement ({$coverImage}) — valeur ignorée.");
            $coverImage = null;
        }
    }

    $author = User::query()
        ->where('email', 'contact@zaynlondji.com')
        ->where('is_admin', true)
        ->first()
        ?? User::query()->where('is_admin', true)->orderBy('id')->first();

    $existing = Post::where('slug', $slug)->first();
    $shouldPublish = (bool) $this->option('publish');

    if ($shouldPublish) {
        $status = 'published';
        $publishedAt = $existing?->published_at ?? now();
    } elseif ($existing && $existing->status === 'published') {
        $status = 'published';
        $publishedAt = $existing->published_at;
    } else {
        $status = 'draft';
        $publishedAt = null;
    }

    $isPremium = (bool) ($meta['is_premium'] ?? false);

    $attributes = [
        'title' => $title,
        'subtitle' => $meta['subtitle'] ?? null,
        'excerpt' => $meta['excerpt'] ?? null,
        'content_markdown' => $markdown,
        'category' => (string) ($meta['category'] ?? 'Stratégie & Acquisition'),
        'tags' => array_values(array_filter(array_map('strval', (array) ($meta['tags'] ?? [])))),
        'cover_image' => $coverImage,
        'cover_image_alt' => $meta['cover_image_alt'] ?? null,
        'cover_image_caption' => $meta['cover_image_caption'] ?? null,
        'video_embed_url' => $meta['video_embed_url'] ?? null,
        'reading_time_minutes' => $readingMinutes,
        'show_toc' => array_key_exists('show_toc', $meta) ? (bool) $meta['show_toc'] : true,
        'key_takeaways' => $normalizeStrings($meta['key_takeaways'] ?? [], 'point'),
        'faq_items' => $faqItems,
        'is_premium' => $isPremium,
        'preview_paragraphs' => max(1, (int) ($meta['preview_paragraphs'] ?? 2)),
        'paywall_title' => $meta['paywall_title'] ?? null,
        'paywall_benefits' => $normalizeStrings($meta['paywall_benefits'] ?? [], 'benefit'),
        'price_cents' => $isPremium ? max(0, (int) ($meta['price_cents'] ?? 0)) : 0,
        'price_xaf' => $isPremium ? max(0, (int) ($meta['price_xaf'] ?? 0)) : 0,
        'currency' => (string) ($meta['currency'] ?? 'EUR'),
        'meta_title' => $meta['meta_title'] ?? null,
        'meta_description' => $meta['meta_description'] ?? null,
        'focus_keyword' => $meta['focus_keyword'] ?? null,
        'seo_keywords' => array_values(array_filter(array_map('strval', (array) ($meta['seo_keywords'] ?? [])))),
        'canonical_url' => $meta['canonical_url'] ?? null,
        'schema_type' => (string) ($meta['schema_type'] ?? 'BlogPosting'),
        'status' => $status,
        'published_via' => 'antigravity',
        'published_at' => $publishedAt,
        'author_id' => $existing?->author_id ?? $author?->id,
    ];

    $post = Post::updateOrCreate(['slug' => $slug], $attributes);

    $this->info($existing ? 'Article mis à jour avec succès.' : 'Article importé avec succès.');
    $this->line("ID       : {$post->id}");
    $this->line("Slug     : {$post->slug}");
    $this->line("Statut   : {$post->status}");
    $this->line("Mots     : {$wordCount} (~{$readingMinutes} min)");
    $this->line('Tarif    : '.($post->is_premium ? "{$post->formattedPrice()} / {$post->formattedPriceXaf()}" : 'Gratuit'));
    $this->line('Admin    : /'.config('app.admin_path')."/posts/{$post->id}/edit");

    return 0;
})->purpose('Importe ou met à jour un article Markdown (+ frontmatter JSON) depuis MEGA dans Filament');

Artisan::command('zayn:import-case-study {path} {--publish : Publier ou maintenir publiée l’étude de cas}', function (string $path) {
    $files = [];
    if (is_dir($path)) {
        $found = glob(rtrim($path, '/\\').DIRECTORY_SEPARATOR.'*.md') ?: [];
        sort($found, SORT_STRING);
        foreach ($found as $f) {
            $base = basename($f);
            if (str_starts_with($base, '_') || str_starts_with($base, '00_')) {
                continue;
            }
            $files[] = $f;
        }
        if ($files === []) {
            $this->warn("Aucun fichier d’étude de cas (*.md) trouvé dans : {$path}");

            return 0;
        }
    } elseif (is_file($path)) {
        $files[] = $path;
    } else {
        $this->error("Chemin introuvable : {$path}");

        return 1;
    }

    $resolveCaseImage = function (?string $imagePath, string $sourceFile, string $slug, string $prefix): ?string {
        $clean = trim((string) $imagePath);
        if ($clean === '') {
            return null;
        }

        if (preg_match('#^(?:https?://|/images/|images/|case-studies/)#i', $clean)) {
            return $clean;
        }

        $candidate = null;
        if (is_file($clean)) {
            $candidate = $clean;
        } else {
            $sameDirPath = dirname($sourceFile).DIRECTORY_SEPARATOR.$clean;
            $imagesDirPath = dirname($sourceFile).DIRECTORY_SEPARATOR.'03_IMAGES'.DIRECTORY_SEPARATOR.basename($clean);
            if (is_file($sameDirPath)) {
                $candidate = $sameDirPath;
            } elseif (is_file($imagesDirPath)) {
                $candidate = $imagesDirPath;
            }
        }

        if ($candidate === null) {
            $this->warn("Image introuvable localement ({$clean}) — valeur ignorée.");

            return null;
        }

        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $this->error("Extension d’image non autorisée : .{$ext} (autorisées : jpg, jpeg, png, webp).");

            return null;
        }

        $contents = file_get_contents($candidate);
        if ($contents === false) {
            return null;
        }

        $filename = Str::slug(pathinfo($candidate, PATHINFO_FILENAME)) ?: $prefix;
        $dest = "case-studies/imported/{$slug}-{$filename}.{$ext}";
        Storage::disk('public')->put($dest, $contents);

        return $dest;
    };

    $shouldPublish = (bool) $this->option('publish');
    $analyzer = app(ContentSeoAnalyzer::class);

    foreach ($files as $file) {
        $raw = file_get_contents($file);
        if ($raw === false) {
            $this->error("Impossible de lire le fichier : {$file}");

            return 1;
        }

        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $meta = [];
        $body = trim($raw);

        if (preg_match('/\A---(?:json)?\s*\R(\{.*?\})\s*\R---\s*(?:\R(.*))?\z/s', $raw, $matches) === 1) {
            $decoded = json_decode($matches[1], true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                $this->error("Frontmatter JSON invalide ({$file}) : ".json_last_error_msg());

                return 1;
            }
            $meta = $decoded;
            $body = trim((string) ($matches[2] ?? ''));
        } else {
            $this->error("Frontmatter JSON manquant dans : {$file}");

            return 1;
        }

        foreach (['title', 'client_name', 'industry', 'category', 'summary'] as $requiredField) {
            if (trim((string) ($meta[$requiredField] ?? '')) === '') {
                $this->error("Champ obligatoire manquant ({$requiredField}) dans : {$file}");

                return 1;
            }
        }

        $sections = [];
        if (preg_match_all('/<!--\s*section:(challenge|solution|results)\s*-->\s*(.*?)(?=<!--\s*section:(?:challenge|solution|results)\s*-->|\z)/is', $body, $secMatches, PREG_SET_ORDER)) {
            foreach ($secMatches as $m) {
                $sections[strtolower($m[1])] = trim($m[2]);
            }
        }

        $challenge = array_key_exists('challenge', $sections) ? $sections['challenge'] : ($meta['challenge'] ?? null);
        $solution = array_key_exists('solution', $sections) ? $sections['solution'] : ($meta['solution'] ?? null);
        $results = array_key_exists('results', $sections) ? $sections['results'] : ($meta['results'] ?? null);

        $title = trim((string) $meta['title']);
        $slug = Str::slug((string) ($meta['slug'] ?? $title)) ?: 'etude-de-cas';
        $existing = CaseStudy::where('slug', $slug)->first();

        $coverImage = array_key_exists('cover_image', $meta)
            ? $resolveCaseImage($meta['cover_image'], $file, $slug, 'cover')
            : $existing?->cover_image;

        $gallery = $existing?->gallery ?? [];
        if (array_key_exists('gallery', $meta) && is_array($meta['gallery'])) {
            $gallery = [];
            foreach ($meta['gallery'] as $idx => $item) {
                if (! is_array($item)) {
                    continue;
                }
                $resolvedImg = $resolveCaseImage((string) ($item['image'] ?? ''), $file, $slug, 'gallery-'.($idx + 1));
                if ($resolvedImg === null) {
                    continue;
                }
                $gallery[] = [
                    'image' => $resolvedImg,
                    'caption' => trim((string) ($item['caption'] ?? '')) ?: null,
                    'alt' => trim((string) ($item['alt'] ?? '')) ?: null,
                ];
            }
        }

        $keySteps = $existing?->key_steps ?? [];
        if (array_key_exists('key_steps', $meta) && is_array($meta['key_steps'])) {
            $keySteps = [];
            foreach ($meta['key_steps'] as $step) {
                if (! is_array($step)) {
                    continue;
                }
                $stepTitle = trim((string) ($step['title'] ?? ''));
                $stepDetail = trim((string) ($step['detail'] ?? ''));
                if ($stepTitle === '' && $stepDetail === '') {
                    continue;
                }
                $keySteps[] = [
                    'title' => $stepTitle,
                    'detail' => $stepDetail,
                ];
            }
        }

        $metrics = $existing?->metrics ?? [];
        if (array_key_exists('metrics', $meta) && is_array($meta['metrics'])) {
            $metrics = [];
            foreach ($meta['metrics'] as $metric) {
                if (! is_array($metric) || trim((string) ($metric['value'] ?? '')) === '' || trim((string) ($metric['label'] ?? '')) === '') {
                    continue;
                }
                $metrics[] = [
                    'value' => trim((string) $metric['value']),
                    'suffix' => trim((string) ($metric['suffix'] ?? '')),
                    'label' => trim((string) $metric['label']),
                ];
            }
        }

        $publishedAt = $existing?->published_at;
        if (filled($meta['published_at'] ?? null)) {
            $publishedAt = \Illuminate\Support\Carbon::parse((string) $meta['published_at']);
        } elseif ($shouldPublish && $publishedAt === null) {
            $publishedAt = now();
        }

        $attributes = [
            'title' => $title,
            'client_name' => trim((string) $meta['client_name']),
            'industry' => trim((string) $meta['industry']),
            'timeline' => array_key_exists('timeline', $meta) ? ($meta['timeline'] ?: null) : $existing?->timeline,
            'role' => array_key_exists('role', $meta) ? ($meta['role'] ?: null) : $existing?->role,
            'location' => array_key_exists('location', $meta) ? ($meta['location'] ?: null) : $existing?->location,
            'category' => trim((string) $meta['category']),
            'summary' => trim((string) $meta['summary']),
            'challenge' => is_string($challenge) && trim($challenge) !== '' ? trim($challenge) : $existing?->challenge,
            'solution' => is_string($solution) && trim($solution) !== '' ? trim($solution) : $existing?->solution,
            'results' => is_string($results) && trim($results) !== '' ? trim($results) : $existing?->results,
            'key_steps' => $keySteps,
            'deliverables' => array_key_exists('deliverables', $meta)
                ? array_values(array_filter(array_map('strval', (array) $meta['deliverables'])))
                : ($existing?->deliverables ?? []),
            'tools' => array_key_exists('tools', $meta)
                ? array_values(array_filter(array_map('strval', (array) $meta['tools'])))
                : ($existing?->tools ?? []),
            'metrics' => $metrics,
            'cover_image' => $coverImage,
            'gallery' => $gallery,
            'website_url' => array_key_exists('website_url', $meta) ? ($meta['website_url'] ?: null) : $existing?->website_url,
            'video_url' => array_key_exists('video_url', $meta) ? ($meta['video_url'] ?: null) : $existing?->video_url,
            'quote_text' => array_key_exists('quote_text', $meta) ? ($meta['quote_text'] ?: null) : $existing?->quote_text,
            'quote_author' => array_key_exists('quote_author', $meta) ? ($meta['quote_author'] ?: null) : $existing?->quote_author,
            'quote_role' => array_key_exists('quote_role', $meta) ? ($meta['quote_role'] ?: null) : $existing?->quote_role,
            'quote_avatar' => array_key_exists('quote_avatar', $meta) ? ($meta['quote_avatar'] ?: null) : $existing?->quote_avatar,
            'focus_keyword' => array_key_exists('focus_keyword', $meta) ? ($meta['focus_keyword'] ?: null) : $existing?->focus_keyword,
            'meta_title' => array_key_exists('meta_title', $meta) ? ($meta['meta_title'] ?: null) : $existing?->meta_title,
            'meta_description' => array_key_exists('meta_description', $meta) ? ($meta['meta_description'] ?: null) : $existing?->meta_description,
            'canonical_url' => array_key_exists('canonical_url', $meta) ? ($meta['canonical_url'] ?: null) : $existing?->canonical_url,
            'robots_noindex' => array_key_exists('robots_noindex', $meta) ? (bool) $meta['robots_noindex'] : ($existing?->robots_noindex ?? false),
            'is_featured' => array_key_exists('is_featured', $meta) ? (bool) $meta['is_featured'] : ($existing?->is_featured ?? false),
            'is_hero_featured' => array_key_exists('is_hero_featured', $meta) ? (bool) $meta['is_hero_featured'] : ($existing?->is_hero_featured ?? false),
            'show_on_home' => array_key_exists('show_on_home', $meta) ? (bool) $meta['show_on_home'] : ($existing?->show_on_home ?? false),
            'hero_badge' => array_key_exists('hero_badge', $meta) ? ($meta['hero_badge'] ?: null) : $existing?->hero_badge,
            'sort_order' => array_key_exists('sort_order', $meta) ? (int) $meta['sort_order'] : ($existing?->sort_order ?? 0),
            'published_at' => $publishedAt,
        ];

        $caseStudy = CaseStudy::updateOrCreate(['slug' => $slug], $attributes);
        $seoReport = $analyzer->analyzeCaseStudy($caseStudy);

        $this->info($existing ? 'Étude de cas mise à jour avec succès.' : 'Étude de cas importée avec succès.');
        $this->line("ID        : {$caseStudy->id}");
        $this->line("Slug      : {$caseStudy->slug}");
        $this->line("Client    : {$caseStudy->client_name}");
        $this->line("Score SEO : {$seoReport['score']}% ({$seoReport['grade']})");
        $this->line('Admin     : /'.config('app.admin_path')."/case-studies/{$caseStudy->id}/edit");
    }

    return 0;
})->purpose('Importe ou met à jour une ou plusieurs études de cas Markdown (+ frontmatter JSON) depuis MEGA');
