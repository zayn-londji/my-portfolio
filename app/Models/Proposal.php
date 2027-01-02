<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Proposal extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'draft' => 'Brouillon',
        'ready' => 'Prête',
        'sent' => 'Envoyée',
        'viewed' => 'Consultée',
        'responded' => 'Répondu',
        'accepted' => 'Validée',
        'archived' => 'Archivée',
    ];

    protected $fillable = [
        'uuid',
        'slug',
        'template_id',
        'user_id',
        'status',
        'client_name',
        'company_name',
        'sector',
        'client_whatsapp',
        'client_email',
        'title',
        'hero_subtitle',
        'intro_message',
        'intro_media_url',
        'intro_media_path',
        'intro_media_label',
        'key_highlights',
        'understood_context',
        'understood_goals',
        'show_reframing',
        'reframing_title',
        'reframing_before_title',
        'reframing_before_points',
        'reframing_after_title',
        'reframing_after_points',
        'reframing_takeaway',
        'reframing_image',
        'bricks',
        'allow_brick_selection',
        'show_roadmap',
        'roadmap_title',
        'roadmap_phases',
        'custom_proofs',
        'show_questions',
        'questions_title',
        'questions_intro',
        'questions',
        'show_budget',
        'budget_title',
        'budget_disclaimer',
        'currency',
        'budget_options',
        'whatsapp_number_override',
        'whatsapp_cta_label',
        'whatsapp_prefill_message',
        'booking_url_override',
        'is_active',
        'allow_pdf_download',
        'notify_on_open',
        'notify_on_response',
        'access_code_hash',
        'expires_at',
        'views_count',
        'unique_views_count',
        'whatsapp_clicks_count',
        'pdf_downloads_count',
        'first_opened_at',
        'last_opened_at',
        'sent_at',
        'converted_inquiry_id',
        'converted_at',
        'first_open_notified_at',
    ];

    protected $hidden = [
        'access_code_hash',
    ];

    protected function casts(): array
    {
        return [
            'key_highlights' => 'array',
            'understood_goals' => 'array',
            'show_reframing' => 'boolean',
            'reframing_before_points' => 'array',
            'reframing_after_points' => 'array',
            'bricks' => 'array',
            'allow_brick_selection' => 'boolean',
            'show_roadmap' => 'boolean',
            'roadmap_phases' => 'array',
            'custom_proofs' => 'array',
            'show_questions' => 'boolean',
            'questions' => 'array',
            'show_budget' => 'boolean',
            'budget_options' => 'array',
            'is_active' => 'boolean',
            'allow_pdf_download' => 'boolean',
            'notify_on_open' => 'boolean',
            'notify_on_response' => 'boolean',
            'expires_at' => 'datetime',
            'first_opened_at' => 'datetime',
            'last_opened_at' => 'datetime',
            'sent_at' => 'datetime',
            'converted_at' => 'datetime',
            'first_open_notified_at' => 'datetime',
            'views_count' => 'integer',
            'unique_views_count' => 'integer',
            'whatsapp_clicks_count' => 'integer',
            'pdf_downloads_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $proposal): void {
            if (blank($proposal->uuid)) {
                $proposal->uuid = (string) Str::uuid();
            }

            if (blank($proposal->slug)) {
                $proposal->slug = static::generateUniqueSlug(
                    $proposal->company_name ?: $proposal->client_name ?: $proposal->title
                );
            }
        });
    }

    public static function generateUniqueSlug(?string $seed = null): string
    {
        $base = Str::slug(trim((string) $seed), '-');
        if ($base === '') {
            $base = 'proposition';
        }
        $base = Str::limit($base, 64, '');

        do {
            $candidate = $base.'-'.Str::lower(Str::random(6));
        } while (static::withTrashed()->where('slug', $candidate)->exists());

        return $candidate;
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ProposalTemplate::class, 'template_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function caseStudies(): BelongsToMany
    {
        return $this->belongsToMany(CaseStudy::class, 'case_study_proposal')
            ->withPivot(['sort_order', 'relevance_note'])
            ->withTimestamps()
            ->orderBy('case_study_proposal.sort_order');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ProposalResponse::class)->latest();
    }

    public function events(): HasMany
    {
        return $this->hasMany(ProposalEvent::class)
            ->latest('created_at')
            ->latest('id');
    }

    public function convertedInquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class, 'converted_inquiry_id');
    }

    /**
     * Resolves an optional intro video or audio capsule safely (no javascript: or arbitrary embeds).
     *
     * @return array{type: string, url: string, label: string, thumbnail?: string, is_vertical?: bool}|null
     */
    public function introMedia(): ?array
    {
        return static::resolveMediaEmbed(
            $this->intro_media_url,
            $this->intro_media_path,
            $this->intro_media_label,
            fn (?string $path): ?string => $this->resolveMediaUrl($path),
        );
    }

    /**
     * Resolves a video media embed for a custom proof card.
     *
     * @param  array<string, mixed>  $proof
     * @return array{type: string, url: string, label: string, thumbnail?: string, is_vertical?: bool}|null
     */
    public function resolveProofMedia(array $proof): ?array
    {
        $media = static::resolveMediaEmbed(
            isset($proof['video_url']) ? (string) $proof['video_url'] : null,
            isset($proof['video_path']) ? (string) $proof['video_path'] : null,
            isset($proof['title']) ? (string) $proof['title'] : null,
            fn (?string $path): ?string => $this->resolveMediaUrl($path),
        );

        if ($media === null || $media['type'] === 'audio') {
            return null;
        }

        if (($proof['media_aspect'] ?? '') === '9:16') {
            $media['is_vertical'] = true;
        }

        return $media;
    }

    /**
     * Shared safe media resolver (YouTube / Shorts / Vimeo / Loom / MP4 / WebM / Audio).
     *
     * @param  callable(?string): ?string|null  $pathResolver
     * @return array{type: string, url: string, label: string, thumbnail?: string, is_vertical?: bool}|null
     */
    public static function resolveMediaEmbed(
        ?string $rawUrl,
        ?string $uploadedPath = null,
        ?string $label = null,
        ?callable $pathResolver = null
    ): ?array {
        $cleanLabel = trim((string) $label);

        $uploaded = trim((string) $uploadedPath);
        if ($uploaded !== '') {
            $ext = strtolower(pathinfo($uploaded, PATHINFO_EXTENSION));
            $resolvedUrl = $pathResolver ? $pathResolver($uploaded) : Storage::disk('public')->url(ltrim($uploaded, '/'));
            if ($resolvedUrl !== null) {
                if (in_array($ext, ['mp3', 'm4a', 'ogg', 'wav', 'aac'], true)) {
                    return [
                        'type' => 'audio',
                        'url' => $resolvedUrl,
                        'label' => $cleanLabel !== '' ? $cleanLabel : 'Note vocale de Zayn',
                    ];
                }

                if (in_array($ext, ['mp4', 'webm', 'mov'], true)) {
                    return [
                        'type' => 'mp4',
                        'url' => $resolvedUrl,
                        'label' => $cleanLabel !== '' ? $cleanLabel : 'Capsule vidéo',
                    ];
                }
            }
        }

        $url = trim((string) $rawUrl);
        if ($url === '') {
            return null;
        }

        $isShorts = preg_match('/youtube\.com\/shorts\//i', $url) === 1;
        if (preg_match('/^https?:\/\/(?:www\.|m\.)?(?:youtube\.com\/(?:watch\?.*v=|shorts\/|embed\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]+)/', $url, $matches) === 1) {
            return [
                'type' => 'youtube',
                'url' => 'https://www.youtube.com/embed/'.$matches[1].'?rel=0',
                'label' => $cleanLabel !== '' ? $cleanLabel : 'Capsule vidéo',
                'thumbnail' => 'https://i.ytimg.com/vi/'.$matches[1].'/hqdefault.jpg',
                'is_vertical' => $isShorts,
            ];
        }

        if (preg_match('/^https?:\/\/(?:www\.)?vimeo\.com\/(\d+)/', $url, $matches) === 1) {
            return [
                'type' => 'vimeo',
                'url' => 'https://player.vimeo.com/video/'.$matches[1],
                'label' => $cleanLabel !== '' ? $cleanLabel : 'Capsule vidéo',
            ];
        }

        if (preg_match('/^https?:\/\/(?:www\.)?loom\.com\/(?:share|embed)\/([A-Za-z0-9]+)/', $url, $matches) === 1) {
            return [
                'type' => 'loom',
                'url' => 'https://www.loom.com/embed/'.$matches[1],
                'label' => $cleanLabel !== '' ? $cleanLabel : 'Capsule vidéo',
            ];
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $path = strtolower((string) ($parts['path'] ?? ''));

        if (in_array($scheme, ['http', 'https'], true)) {
            if (Str::endsWith($path, ['.mp4', '.webm'])) {
                return [
                    'type' => 'mp4',
                    'url' => $url,
                    'label' => $cleanLabel !== '' ? $cleanLabel : 'Capsule vidéo',
                ];
            }

            if (Str::endsWith($path, ['.mp3', '.m4a', '.ogg', '.wav'])) {
                return [
                    'type' => 'audio',
                    'url' => $url,
                    'label' => $cleanLabel !== '' ? $cleanLabel : 'Note vocale de Zayn',
                ];
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function defaultSelectedBrickTitles(): array
    {
        $titles = [];
        foreach (array_values(array_filter((array) ($this->bricks ?? []), 'is_array')) as $brick) {
            $isOptional = filter_var($brick['is_optional'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $selectedByDefault = array_key_exists('selected_by_default', $brick)
                ? filter_var($brick['selected_by_default'], FILTER_VALIDATE_BOOLEAN)
                : true;

            if (! $isOptional || $selectedByDefault) {
                $title = trim((string) ($brick['title'] ?? ''));
                if ($title !== '') {
                    $titles[] = $title;
                }
            }
        }

        return $titles;
    }

    public function convertToInquiry(): Inquiry
    {
        if ($this->converted_inquiry_id !== null) {
            $existing = Inquiry::find($this->converted_inquiry_id);
            if ($existing) {
                return $existing;
            }
        }

        $latestResponse = $this->responses()->first();
        $selectedBricks = is_array($latestResponse?->selected_bricks) && $latestResponse->selected_bricks !== []
            ? $latestResponse->selected_bricks
            : collect((array) ($this->bricks ?? []))
                ->filter('is_array')
                ->pluck('title')
                ->filter()
                ->values()
                ->all();

        $lines = [
            'Proposition convertie : '.$this->title,
            'Lien privé : '.$this->publicUrl(),
        ];

        if (filled($this->client_whatsapp)) {
            $lines[] = 'WhatsApp client : '.$this->client_whatsapp;
        }
        if (filled($this->sector)) {
            $lines[] = 'Secteur : '.$this->sector;
        }
        if ($selectedBricks !== []) {
            $lines[] = 'Briques retenues : '.implode(', ', $selectedBricks);
        }
        if (filled($latestResponse?->selected_budget_option)) {
            $lines[] = 'Option budgétaire : '.$latestResponse->selected_budget_option;
        }

        if ($latestResponse && is_array($latestResponse->answers) && $latestResponse->answers !== []) {
            $lines[] = '';
            $lines[] = 'Réponses de cadrage :';
            foreach ($latestResponse->answers as $answer) {
                $q = (string) ($answer['question'] ?? '');
                $val = implode(' — ', array_filter([
                    filled($answer['status'] ?? null) ? ProposalResponse::statusLabel($answer['status']) : null,
                    $answer['text'] ?? ($answer['note'] ?? null),
                ]));
                if ($q !== '') {
                    $lines[] = '- '.$q.' : '.($val !== '' ? $val : 'Non renseigné');
                }
            }
        }

        if (filled($latestResponse?->free_comment)) {
            $lines[] = '';
            $lines[] = 'Commentaire client : '.$latestResponse->free_comment;
        }

        $inquiry = Inquiry::create([
            'name' => $this->client_name,
            'email' => filled($this->client_email) ? $this->client_email : ('proposition-'.$this->id.'@whatsapp.local'),
            'organization' => $this->company_name,
            'service_pillar' => $this->sector ?: 'Accompagnement complet',
            'budget_range' => $latestResponse?->selected_budget_option ?: 'Sur devis',
            'message' => implode("\n", $lines),
            'status' => 'qualified',
        ]);

        $updates = [
            'converted_inquiry_id' => $inquiry->id,
            'converted_at' => now(),
        ];
        if ($this->status !== 'archived') {
            $updates['status'] = 'accepted';
        }
        $this->update($updates);

        return $inquiry;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'draft' => 'gray',
            'ready' => 'info',
            'sent' => 'warning',
            'viewed' => 'primary',
            'responded' => 'success',
            'accepted' => 'success',
            'archived' => 'danger',
            default => 'gray',
        };
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isAccessible(): bool
    {
        return $this->is_active && ! $this->isExpired() && filled($this->slug);
    }

    public function requiresAccessCode(): bool
    {
        return filled($this->access_code_hash);
    }

    public function publicUrl(): string
    {
        return route('proposals.show', ['slug' => $this->slug]);
    }

    public function previewUrl(): string
    {
        return route('proposals.show', ['slug' => $this->slug, 'preview' => 1]);
    }

    public function pdfUrl(): string
    {
        return route('proposals.pdf', ['slug' => $this->slug]);
    }

    public function adminPdfUrl(): string
    {
        return route('proposals.pdf', ['slug' => $this->slug, 'preview' => 1]);
    }

    public function notificationRecipientEmail(): ?string
    {
        $email = trim((string) ($this->user?->email ?: SiteSetting::get('contact_email') ?: config('mail.from.address')));

        return $email !== '' ? $email : null;
    }

    /**
     * @return array{label: string, color: string}
     */
    public function followUpStatus(): array
    {
        if ($this->status === 'accepted') {
            return ['label' => 'Validée', 'color' => 'success'];
        }

        if ($this->status === 'responded') {
            return ['label' => 'Réponse reçue — à conclure', 'color' => 'success'];
        }

        if ($this->status === 'viewed') {
            if ($this->last_opened_at !== null && $this->last_opened_at->lte(now()->subHours(24))) {
                return ['label' => 'Ouverte — à relancer', 'color' => 'warning'];
            }

            return ['label' => 'Consultée récemment', 'color' => 'info'];
        }

        if ($this->status === 'sent') {
            if ($this->sent_at !== null && $this->sent_at->lte(now()->subDays(2))) {
                return ['label' => 'Envoyée — non ouverte', 'color' => 'warning'];
            }

            return ['label' => 'Envoyée', 'color' => 'gray'];
        }

        if ($this->status === 'ready') {
            return ['label' => 'Prête à envoyer', 'color' => 'info'];
        }

        return ['label' => 'Brouillon', 'color' => 'gray'];
    }

    public function displayClientLabel(): string
    {
        $company = trim((string) $this->company_name);
        $client = trim((string) $this->client_name);

        if ($company !== '' && $client !== '' && mb_strtolower($company) !== mb_strtolower($client)) {
            return $company.' · '.$client;
        }

        return $company !== '' ? $company : $client;
    }

    public function resolvedWhatsappNumber(): ?string
    {
        $raw = filled($this->whatsapp_number_override)
            ? (string) $this->whatsapp_number_override
            : (string) SiteSetting::get('whatsapp_number', '');

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        return $digits !== '' ? $digits : null;
    }

    public function resolvedBookingUrl(): ?string
    {
        $url = trim((string) (filled($this->booking_url_override)
            ? $this->booking_url_override
            : SiteSetting::get('booking_url', '')));

        return $url !== '' ? $url : null;
    }

    /**
     * @param  list<string>  $selectedBricks
     */
    public function buildClientWhatsappUrl(?string $selectedOption = null, ?string $cadrageNote = null, array $selectedBricks = []): ?string
    {
        $digits = $this->resolvedWhatsappNumber();
        if ($digits === null) {
            return null;
        }

        if (filled($this->whatsapp_prefill_message) && blank($selectedOption) && blank($cadrageNote) && $selectedBricks === []) {
            $message = trim((string) $this->whatsapp_prefill_message);
        } else {
            $parts = [
                'Bonjour Zayn,',
                'Je viens de consulter ma proposition stratégique « '.$this->title.' » ('.$this->displayClientLabel().').',
            ];

            if ($selectedBricks !== []) {
                $parts[] = 'Briques retenues : '.implode(', ', array_slice($selectedBricks, 0, 8)).'.';
            }

            if (filled($selectedOption)) {
                $parts[] = 'Option qui m’intéresse : '.trim((string) $selectedOption).'.';
            }

            if ($cadrageNote === 'cadrage_complete') {
                $parts[] = 'J’ai également complété les questions de cadrage directement sur la page.';
            } elseif (filled($cadrageNote)) {
                $parts[] = trim((string) $cadrageNote);
            }

            $parts[] = 'Je suis disponible pour qu’on avance sur la suite.';
            $message = implode("\n\n", $parts);
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    public function buildSendToClientWhatsappUrl(): string
    {
        $clientDigits = preg_replace('/\D+/', '', (string) $this->client_whatsapp) ?? '';
        $greeting = filled($this->client_name)
            ? 'Bonjour '.trim((string) $this->client_name).','
            : 'Bonjour,';

        $message = implode("\n\n", [
            $greeting,
            'Suite à notre échange, j’ai préparé une proposition stratégique sur mesure pour '.($this->company_name ?: 'votre activité').'.',
            'Vous pouvez la consulter ici (lecture fluide sur téléphone) :'."\n".$this->publicUrl(),
            'À la fin de la page, quelques questions rapides vous permettent de me partager vos réponses directement pour qu’on avance sereinement.',
            'Dites-moi ce que vous en pensez !',
        ]);

        if ($clientDigits !== '') {
            return 'https://wa.me/'.$clientDigits.'?text='.rawurlencode($message);
        }

        return 'https://wa.me/?text='.rawurlencode($message);
    }

    public function renderMarkdown(?string $markdown): string
    {
        $text = trim((string) $markdown);
        if ($text === '') {
            return '';
        }

        return Str::markdown($text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function resolveMediaUrl(?string $path): ?string
    {
        $clean = trim((string) $path);
        if ($clean === '') {
            return null;
        }

        if (Str::startsWith($clean, ['http://', 'https://'])) {
            return $clean;
        }

        if (Str::startsWith($clean, ['/images/', 'images/'])) {
            return asset(ltrim($clean, '/'));
        }

        return Storage::disk('public')->url(ltrim($clean, '/'));
    }

    /**
     * Normalize a string or Repeater array list into a flat list of strings.
     *
     * @return list<string>
     */
    public static function normalizeStringList(mixed $items): array
    {
        return collect(is_array($items) ? $items : [])
            ->map(fn ($item) => is_array($item) ? (string) ($item['text'] ?? $item['label'] ?? $item['value'] ?? '') : (string) $item)
            ->map(fn (string $text) => trim($text))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function normalizedQuestions(): array
    {
        $out = [];
        foreach ((array) ($this->questions ?? []) as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $questionText = trim((string) ($row['question'] ?? ''));
            if ($questionText === '') {
                continue;
            }

            $out[] = [
                'id' => filled($row['id'] ?? null) ? (string) $row['id'] : 'q-'.($index + 1),
                'question' => $questionText,
                'type' => in_array($row['type'] ?? '', ['yes_no_unsure', 'text'], true) ? $row['type'] : 'yes_no_unsure',
                'helper_text' => trim((string) ($row['helper_text'] ?? '')),
                'required' => (bool) ($row['required'] ?? false),
            ];
        }

        return $out;
    }

    public function formatAmount(mixed $xaf, mixed $eur): string
    {
        $currency = strtoupper((string) ($this->currency ?: 'XAF'));
        $hasXaf = is_numeric($xaf) && (float) $xaf > 0;
        $hasEur = is_numeric($eur) && (float) $eur > 0;

        $xafFormatted = $hasXaf ? number_format((float) $xaf, 0, ',', ' ').' FCFA' : null;
        $eurFormatted = $hasEur ? number_format((float) $eur, 0, ',', ' ').' €' : null;

        if ($currency === 'EUR') {
            return $eurFormatted ?: ($xafFormatted ?: 'Sur mesure');
        }

        if ($currency === 'BOTH') {
            if ($xafFormatted && $eurFormatted) {
                return $xafFormatted.' · '.$eurFormatted;
            }

            return $xafFormatted ?: ($eurFormatted ?: 'Sur mesure');
        }

        return $xafFormatted ?: ($eurFormatted ?: 'Sur mesure');
    }

    public function cloneForNewClient(): self
    {
        $copy = $this->replicate([
            'uuid',
            'slug',
            'status',
            'access_code_hash',
            'views_count',
            'unique_views_count',
            'whatsapp_clicks_count',
            'pdf_downloads_count',
            'first_opened_at',
            'last_opened_at',
            'sent_at',
            'converted_inquiry_id',
            'converted_at',
            'first_open_notified_at',
        ]);

        $copy->uuid = (string) Str::uuid();
        $copy->slug = static::generateUniqueSlug($this->company_name ?: $this->client_name ?: $this->title);
        $copy->client_name = $this->client_name.' (Copie)';
        $copy->status = 'draft';
        $copy->is_active = true;
        $copy->access_code_hash = null;
        $copy->views_count = 0;
        $copy->unique_views_count = 0;
        $copy->whatsapp_clicks_count = 0;
        $copy->pdf_downloads_count = 0;
        $copy->first_opened_at = null;
        $copy->last_opened_at = null;
        $copy->sent_at = null;
        $copy->converted_inquiry_id = null;
        $copy->converted_at = null;
        $copy->first_open_notified_at = null;
        $copy->user_id = auth()->id() ?? $this->user_id;
        $copy->save();

        $pivotSync = [];
        foreach ($this->caseStudies as $caseStudy) {
            $pivotSync[$caseStudy->id] = [
                'sort_order' => (int) ($caseStudy->pivot->sort_order ?? 0),
                'relevance_note' => $caseStudy->pivot->relevance_note,
            ];
        }
        if ($pivotSync !== []) {
            $copy->caseStudies()->sync($pivotSync);
        }

        return $copy;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
