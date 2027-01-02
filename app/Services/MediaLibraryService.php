<?php

namespace App\Services;

use App\Services\Security\SvgSanitizerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class MediaLibraryService
{
    public const MIRROR_DIR = '_assets-mirror';

    /** @var array<string, list<string>> */
    public const TYPE_EXTENSIONS = [
        'image' => ['webp', 'png', 'jpg', 'jpeg', 'gif', 'avif'],
        'svg' => ['svg'],
        'video' => ['mp4', 'webm', 'mov'],
        'audio' => ['mp3', 'm4a', 'ogg', 'wav'],
        'pdf' => ['pdf'],
    ];

    /** @var array<string, string> */
    public const TYPE_LABELS = [
        'all' => 'Tous',
        'image' => 'Images',
        'svg' => 'SVG',
        'video' => 'Vidéos',
        'audio' => 'Audio',
        'pdf' => 'PDF',
    ];

    /**
     * @return list<string>
     */
    public static function allowedExtensions(): array
    {
        return array_merge(...array_values(self::TYPE_EXTENSIONS));
    }

    public static function detectType(string $extension): ?string
    {
        $ext = strtolower(ltrim($extension, '.'));

        foreach (self::TYPE_EXTENSIONS as $type => $extensions) {
            if (in_array($ext, $extensions, true)) {
                return $type;
            }
        }

        return null;
    }

    public static function encodeId(string $source, string $relativePath): string
    {
        $raw = $source.':'.str_replace('\\', '/', ltrim($relativePath, '/'));

        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    /**
     * @return array{source: string, path: string}|null
     */
    public static function decodeId(string $id): ?array
    {
        $padded = strtr($id, '-_', '+/');
        $mod = strlen($padded) % 4;
        if ($mod > 0) {
            $padded .= str_repeat('=', 4 - $mod);
        }

        $decoded = base64_decode($padded, true);
        if ($decoded === false || ! str_contains($decoded, ':')) {
            return null;
        }

        [$source, $path] = explode(':', $decoded, 2);
        $cleanPath = str_replace('\\', '/', ltrim($path, '/'));

        if (! in_array($source, ['storage', 'public_assets'], true)) {
            return null;
        }

        if ($cleanPath === '' || str_contains($cleanPath, '..') || str_contains($cleanPath, "\0")) {
            return null;
        }

        if ($source === 'public_assets' && ! Str::startsWith($cleanPath, ['images/', 'videos/'])) {
            return null;
        }

        $ext = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
        if (self::detectType($ext) === null) {
            return null;
        }

        return [
            'source' => $source,
            'path' => $cleanPath,
        ];
    }

    /**
     * Lists all allowed public media files from storage/app/public and public/(images|videos).
     *
     * @return array{
     *     items: list<array<string, mixed>>,
     *     stats: array{total: int, images: int, svgs: int, videos: int, audio: int, pdfs: int, total_bytes: int, total_human: string},
     *     folders: array<string, string>
     * }
     */
    public function listAll(
        string $type = 'all',
        string $source = 'all',
        string $folder = 'all',
        string $search = '',
        string $sort = 'newest'
    ): array {
        $allItems = array_merge(
            $this->scanStoragePublic(),
            $this->scanPublicAssets('images'),
            $this->scanPublicAssets('videos'),
        );

        $stats = [
            'total' => count($allItems),
            'images' => 0,
            'svgs' => 0,
            'videos' => 0,
            'audio' => 0,
            'pdfs' => 0,
            'total_bytes' => 0,
            'total_human' => '0 Ko',
        ];

        $folders = [];
        foreach ($allItems as $item) {
            $stats['total_bytes'] += (int) $item['size_bytes'];
            match ($item['type']) {
                'image' => $stats['images']++,
                'svg' => $stats['svgs']++,
                'video' => $stats['videos']++,
                'audio' => $stats['audio']++,
                'pdf' => $stats['pdfs']++,
                default => null,
            };
            $folders[$item['folder']] = $item['folder'];
        }
        ksort($folders);
        $stats['total_human'] = $this->humanFileSize($stats['total_bytes']);

        $term = mb_strtolower(trim($search));
        $filtered = array_values(array_filter($allItems, function (array $item) use ($type, $source, $folder, $term): bool {
            if ($type !== 'all' && $item['type'] !== $type) {
                return false;
            }
            if ($source !== 'all' && $item['source'] !== $source) {
                return false;
            }
            if ($folder !== 'all' && $item['folder'] !== $folder) {
                return false;
            }
            if ($term !== '') {
                $haystack = mb_strtolower($item['name'].' '.$item['folder'].' '.$item['extension']);
                if (! str_contains($haystack, $term)) {
                    return false;
                }
            }

            return true;
        }));

        usort($filtered, function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'name_asc' => strcasecmp((string) $a['name'], (string) $b['name']),
                'size_desc' => $b['size_bytes'] <=> $a['size_bytes'],
                'size_asc' => $a['size_bytes'] <=> $b['size_bytes'],
                default => $b['modified_at'] <=> $a['modified_at'],
            };
        });

        return [
            'items' => $filtered,
            'stats' => $stats,
            'folders' => $folders,
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, folders: array<string, string>}
     */
    public function listPickerItems(bool $includeSvg = false): array
    {
        $allowedTypes = $includeSvg ? ['image', 'svg'] : ['image'];
        $all = $this->listAll(type: 'all', sort: 'newest');

        $pickerItems = [];
        $folders = [];

        foreach ($all['items'] as $item) {
            if (! in_array($item['type'], $allowedTypes, true)) {
                continue;
            }

            $alt = Str::headline(pathinfo((string) $item['name'], PATHINFO_FILENAME));
            $folders[$item['folder']] = $item['folder'];
            $pickerItems[] = [
                'id' => $item['id'],
                'name' => $item['name'],
                'folder' => $item['folder'],
                'source' => $item['source'],
                'source_label' => $item['source_label'],
                'type' => $item['type'],
                'extension' => $item['extension'],
                'url' => $item['url'],
                'relative_url' => $item['relative_url'],
                'path' => $item['path'],
                'size_human' => $item['size_human'],
                'modified_label' => $item['modified_label'],
                'markdown' => '!['.$alt.']('.$item['url'].')',
            ];
        }

        ksort($folders);

        return [
            'items' => $pickerItems,
            'folders' => $folders,
        ];
    }

    /**
     * Ensures a media item exists on the public storage disk (mirroring static public assets idempotently).
     */
    public function ensureOnPublicDisk(string $id): ?string
    {
        $decoded = self::decodeId($id);
        if ($decoded === null) {
            return null;
        }

        $disk = Storage::disk('public');

        if ($decoded['source'] === 'storage') {
            return $disk->exists($decoded['path']) ? $decoded['path'] : null;
        }

        $absolute = public_path($decoded['path']);
        if (! is_file($absolute)) {
            return null;
        }

        $mirrorPath = self::MIRROR_DIR.'/'.ltrim($decoded['path'], '/');
        if (! $disk->exists($mirrorPath)) {
            $bytes = @file_get_contents($absolute);
            if (! is_string($bytes) || ! $disk->put($mirrorPath, $bytes)) {
                return null;
            }
        }

        return $mirrorPath;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(string $id): ?array
    {
        $decoded = self::decodeId($id);
        if ($decoded === null) {
            return null;
        }

        if ($decoded['source'] === 'storage') {
            $disk = Storage::disk('public');
            if (! $disk->exists($decoded['path'])) {
                return null;
            }
            $absolute = $disk->path($decoded['path']);
            $item = $this->buildItem(
                source: 'storage',
                relativePath: $decoded['path'],
                absolutePath: $absolute,
                publicUrl: $disk->url($decoded['path']),
                relativeUrl: '/storage/'.ltrim($decoded['path'], '/'),
                folderPrefix: 'storage',
            );
        } else {
            $absolute = public_path($decoded['path']);
            if (! is_file($absolute)) {
                return null;
            }
            $item = $this->buildItem(
                source: 'public_assets',
                relativePath: $decoded['path'],
                absolutePath: $absolute,
                publicUrl: asset($decoded['path']),
                relativeUrl: '/'.ltrim($decoded['path'], '/'),
                folderPrefix: '',
            );
        }

        if ($item === null) {
            return null;
        }

        $dimensions = null;
        if ($item['type'] === 'image' && is_file($absolute)) {
            $size = @getimagesize($absolute);
            if (is_array($size) && $size[0] > 0 && $size[1] > 0) {
                $dimensions = $size[0].' × '.$size[1].' px';
            }
        }

        $alt = Str::headline(pathinfo($item['name'], PATHINFO_FILENAME));
        $item['dimensions'] = $dimensions;
        $item['markdown'] = in_array($item['type'], ['image', 'svg'], true)
            ? '!['.$alt.']('.$item['url'].')'
            : '['.$item['name'].']('.$item['url'].')';

        return $item;
    }

    /**
     * @return array<string, mixed>
     */
    public function upload(UploadedFile $file, string $directory = 'media', bool $convertToWebp = false): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (self::detectType($ext) === null) {
            throw new InvalidArgumentException('Format de fichier non autorisé (.'.$ext.').');
        }

        $sanitizedSvg = null;
        if ($ext === 'svg') {
            $rawContent = (string) @file_get_contents($file->getRealPath());
            $sanitizedSvg = app(SvgSanitizerService::class)->sanitize($rawContent);
        }

        $webpBytes = null;
        if ($convertToWebp && in_array($ext, ['png', 'jpg', 'jpeg'], true) && function_exists('imagewebp')) {
            $webpBytes = $this->encodeImageToWebp((string) $file->getRealPath(), $ext);
            if ($webpBytes !== null && $webpBytes !== '') {
                $ext = 'webp';
            } else {
                $webpBytes = null;
            }
        }

        $cleanDir = trim(str_replace('\\', '/', $directory), '/');
        $cleanDir = preg_replace('/[^a-zA-Z0-9\/_-]/', '', $cleanDir) ?? '';
        if ($cleanDir === '' || str_contains($cleanDir, '..')) {
            $cleanDir = 'media/'.now()->format('Y/m');
        }

        $baseName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        if ($baseName === '') {
            $baseName = 'media-'.Str::lower(Str::random(6));
        }

        $disk = Storage::disk('public');
        $filename = $baseName.'.'.$ext;
        $counter = 1;
        while ($disk->exists($cleanDir.'/'.$filename)) {
            $filename = $baseName.'-'.$counter.'.'.$ext;
            $counter++;
        }

        if ($sanitizedSvg !== null) {
            $storedPath = $cleanDir.'/'.$filename;
            $saved = $disk->put($storedPath, $sanitizedSvg);
            if (! $saved) {
                throw new InvalidArgumentException('Impossible d’enregistrer le fichier SVG assaini.');
            }
        } elseif ($webpBytes !== null) {
            $storedPath = $cleanDir.'/'.$filename;
            $saved = $disk->put($storedPath, $webpBytes);
            if (! $saved) {
                throw new InvalidArgumentException('Impossible d’enregistrer l’image WebP convertie.');
            }
        } else {
            $storedPath = $disk->putFileAs($cleanDir, $file, $filename);
            if (! is_string($storedPath) || $storedPath === '') {
                throw new InvalidArgumentException('Impossible d’enregistrer le fichier.');
            }
        }

        return $this->findById(self::encodeId('storage', $storedPath)) ?? [
            'id' => self::encodeId('storage', $storedPath),
            'path' => $storedPath,
            'name' => $filename,
            'url' => $disk->url($storedPath),
        ];
    }

    private function encodeImageToWebp(string $realPath, string $sourceExt): ?string
    {
        if ($realPath === '' || ! is_file($realPath)) {
            return null;
        }

        $img = match ($sourceExt) {
            'png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($realPath) : false,
            'jpg', 'jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($realPath) : false,
            default => false,
        };

        if (! $img instanceof \GdImage) {
            return null;
        }

        if ($sourceExt === 'png') {
            if (! imageistruecolor($img)) {
                imagepalettetotruecolor($img);
            }
            imagealphablending($img, true);
            imagesavealpha($img, true);
        }

        ob_start();
        $ok = @imagewebp($img, null, 84);
        $bytes = ob_get_clean();
        unset($img);

        if (! $ok || ! is_string($bytes) || $bytes === '') {
            return null;
        }

        return $bytes;
    }

    public function deleteById(string $id): bool
    {
        $decoded = self::decodeId($id);
        if ($decoded === null || $decoded['source'] !== 'storage') {
            return false;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($decoded['path'])) {
            return false;
        }

        return $disk->delete($decoded['path']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function scanStoragePublic(): array
    {
        $disk = Storage::disk('public');
        $items = [];

        foreach ($disk->allFiles() as $relativePath) {
            $clean = str_replace('\\', '/', ltrim($relativePath, '/'));
            if (str_contains($clean, '..') || str_starts_with($clean, self::MIRROR_DIR.'/')) {
                continue;
            }
            $absolute = $disk->path($clean);
            if (! is_file($absolute)) {
                continue;
            }
            $item = $this->buildItem(
                source: 'storage',
                relativePath: $clean,
                absolutePath: $absolute,
                publicUrl: $disk->url($clean),
                relativeUrl: '/storage/'.$clean,
                folderPrefix: 'storage',
            );
            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function scanPublicAssets(string $subDir): array
    {
        $root = public_path($subDir);
        if (! is_dir($root)) {
            return [];
        }

        $items = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $fileInfo */
        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile()) {
                continue;
            }

            $absolute = $fileInfo->getPathname();
            $relativeWithinSub = ltrim(str_replace('\\', '/', Str::after($absolute, $root)), '/');
            $relativePath = $subDir.'/'.$relativeWithinSub;

            $item = $this->buildItem(
                source: 'public_assets',
                relativePath: $relativePath,
                absolutePath: $absolute,
                publicUrl: asset($relativePath),
                relativeUrl: '/'.$relativePath,
                folderPrefix: '',
            );
            if ($item !== null) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildItem(
        string $source,
        string $relativePath,
        string $absolutePath,
        string $publicUrl,
        string $relativeUrl,
        string $folderPrefix
    ): ?array {
        $name = basename($relativePath);
        if (str_starts_with($name, '.')) {
            return null;
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $type = self::detectType($extension);
        if ($type === null) {
            return null;
        }

        $dir = trim(str_replace('\\', '/', dirname($relativePath)), './');
        $folder = trim(($folderPrefix !== '' ? $folderPrefix.'/' : '').$dir, '/');
        if ($folder === '') {
            $folder = $folderPrefix !== '' ? $folderPrefix : 'public';
        }

        $bytes = (int) (@filesize($absolutePath) ?: 0);
        $modifiedAt = (int) (@filemtime($absolutePath) ?: 0);

        return [
            'id' => self::encodeId($source, $relativePath),
            'source' => $source,
            'source_label' => $source === 'storage' ? 'Upload' : 'Asset site',
            'path' => $relativePath,
            'folder' => $folder,
            'name' => $name,
            'extension' => strtoupper($extension),
            'type' => $type,
            'type_label' => self::TYPE_LABELS[$type] ?? strtoupper($extension),
            'url' => $publicUrl,
            'relative_url' => $relativeUrl,
            'size_bytes' => $bytes,
            'size_human' => $this->humanFileSize($bytes),
            'modified_at' => $modifiedAt,
            'modified_label' => $modifiedAt > 0 ? date('d/m/Y H:i', $modifiedAt) : '—',
            'deletable' => $source === 'storage',
        ];
    }

    private function humanFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', ' ').' Mo';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', ' ').' Ko';
        }

        return $bytes.' o';
    }
}
