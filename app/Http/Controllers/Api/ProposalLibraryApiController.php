<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProposalBrick;
use App\Models\ProposalProof;
use App\Models\ProposalTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProposalLibraryApiController extends Controller
{
    public function templates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'include_inactive' => ['nullable', 'boolean'],
        ]);

        $query = ($validated['include_inactive'] ?? false)
            ? ProposalTemplate::query()->orderBy('sort_order')->orderBy('name')
            : ProposalTemplate::active();

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function bricks(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:40'],
            'include_inactive' => ['nullable', 'boolean'],
        ]);

        $query = ($validated['include_inactive'] ?? false)
            ? ProposalBrick::query()->orderBy('sort_order')->orderBy('title')
            : ProposalBrick::active();

        if (filled($validated['category'] ?? null)) {
            $query->where('category', (string) $validated['category']);
        }

        return response()->json([
            'data' => $query->get(),
            'categories' => ProposalBrick::CATEGORIES,
        ]);
    }

    public function proofs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:40'],
            'include_inactive' => ['nullable', 'boolean'],
        ]);

        $query = ($validated['include_inactive'] ?? false)
            ? ProposalProof::query()->orderBy('sort_order')->orderBy('title')
            : ProposalProof::active();

        if (filled($validated['category'] ?? null)) {
            $query->where('category', (string) $validated['category']);
        }

        return response()->json([
            'data' => $query->get(),
            'categories' => ProposalProof::CATEGORIES,
            'aspects' => ProposalProof::ASPECTS,
        ]);
    }
}
