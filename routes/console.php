<?php

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Artisan::command('zayn:api-token {name=antigravity}', function (string $name) {
    $user = User::query()
        ->where('email', 'contact@zaynlondji.com')
        ->where('is_admin', true)
        ->first()
        ?? User::query()->where('is_admin', true)->orderBy('id')->first();

    if (! $user) {
        $this->error('Aucun administrateur trouvé. Lancez php artisan db:seed après avoir configuré ZAYN_ADMIN_PASSWORD.');

        return 1;
    }

    $token = $user->createToken($name, ['posts:publish'])->plainTextToken;
    $this->info("Token Sanctum créé pour [{$name}] :");
    $this->line($token);

    return 0;
})->purpose('Génère un Bearer token API pour publier des articles en 1 clic depuis Antigravity ou Codex');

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
    $this->line("Admin    : /admin/posts/{$post->id}/edit");

    return 0;
})->purpose('Importe ou met à jour un article Markdown (+ frontmatter JSON) depuis MEGA dans Filament');
