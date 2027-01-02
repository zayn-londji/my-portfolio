<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithContentApi;
use App\Http\Controllers\Controller;
use App\Services\MediaLibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class MediaApiController extends Controller
{
    use InteractsWithContentApi;

    public function index(Request $request, MediaLibraryService $mediaLibrary): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'in:all,image,svg,video,audio,pdf'],
            'source' => ['sometimes', 'in:all,storage,public_assets'],
            'folder' => ['nullable', 'string', 'max:180'],
            'search' => ['nullable', 'string', 'max:120'],
            'sort' => ['sometimes', 'in:newest,name_asc,size_desc,size_asc'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $listing = $mediaLibrary->listAll(
            type: $validated['type'] ?? 'all',
            source: $validated['source'] ?? 'all',
            folder: filled($validated['folder'] ?? null) ? (string) $validated['folder'] : 'all',
            search: (string) ($validated['search'] ?? ''),
            sort: $validated['sort'] ?? 'newest',
        );

        $perPage = (int) ($validated['per_page'] ?? 30);
        $page = (int) ($validated['page'] ?? 1);
        $total = count($listing['items']);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;
        $items = array_slice($listing['items'], $offset, $perPage);

        return response()->json([
            'data' => $items,
            'meta' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => $lastPage,
            ],
            'stats' => $listing['stats'],
            'folders' => array_values($listing['folders']),
        ]);
    }

    public function store(Request $request, MediaLibraryService $mediaLibrary): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:20480'],
            'directory' => ['nullable', 'string', 'max:120'],
            'optimize_webp' => ['nullable', 'boolean'],
        ]);

        $directory = filled($validated['directory'] ?? null)
            ? (string) $validated['directory']
            : 'media/'.now()->format('Y/m');
        $optimizeWebp = array_key_exists('optimize_webp', $validated)
            ? (bool) $validated['optimize_webp']
            : true;

        try {
            $item = $mediaLibrary->upload(
                $validated['file'],
                $directory,
                $optimizeWebp,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => [
                    'file' => [$e->getMessage()],
                ],
            ], 422);
        }

        $this->auditMutation($request, 'upload', 'media', (string) ($item['path'] ?? ''), [
            'directory' => $directory,
            'optimize_webp' => $optimizeWebp,
        ]);

        return response()->json([
            'message' => 'Média importé avec succès.',
            'storage_path' => $item['path'] ?? null,
            'relative_url' => $item['relative_url'] ?? null,
            'public_url' => $item['url'] ?? null,
            'markdown' => $item['markdown'] ?? '',
            'data' => $item,
        ], 201);
    }

    public function destroy(Request $request, string $mediaId, MediaLibraryService $mediaLibrary): JsonResponse
    {
        $item = $mediaLibrary->findById($mediaId);
        if ($item === null) {
            return response()->json([
                'message' => 'Média introuvable.',
            ], 404);
        }

        if (($item['source'] ?? null) !== 'storage') {
            return response()->json([
                'message' => 'Les assets statiques du site sont protégés en lecture seule.',
            ], 403);
        }

        $deleted = $mediaLibrary->deleteById($mediaId);
        if (! $deleted) {
            return response()->json([
                'message' => 'Impossible de supprimer ce média.',
            ], 404);
        }

        $this->auditMutation($request, 'delete', 'media', (string) ($item['path'] ?? $mediaId));

        return response()->json([
            'message' => 'Média supprimé.',
        ]);
    }
}
