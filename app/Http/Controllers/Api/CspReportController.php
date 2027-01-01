<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CspReportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $raw = substr((string) $request->getContent(), 0, 8192);
        $decoded = json_decode($raw, true);

        if (is_array($decoded)) {
            $reports = isset($decoded['csp-report']) && is_array($decoded['csp-report'])
                ? [$decoded['csp-report']]
                : (array_is_list($decoded) ? $decoded : [$decoded]);

            foreach (array_slice($reports, 0, 5) as $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $body = is_array($entry['body'] ?? null) ? $entry['body'] : $entry;

                Log::warning('CSP violation report', [
                    'document_uri' => Str::limit((string) ($body['document-uri'] ?? $body['documentURL'] ?? ''), 255, ''),
                    'violated_directive' => Str::limit((string) ($body['violated-directive'] ?? $body['effectiveDirective'] ?? ''), 120, ''),
                    'effective_directive' => Str::limit((string) ($body['effective-directive'] ?? $body['effectiveDirective'] ?? ''), 120, ''),
                    'blocked_uri' => Str::limit((string) ($body['blocked-uri'] ?? $body['blockedURL'] ?? ''), 255, ''),
                    'source_file' => Str::limit((string) ($body['source-file'] ?? $body['sourceFile'] ?? ''), 255, ''),
                    'line_number' => $body['line-number'] ?? $body['lineNumber'] ?? null,
                ]);
            }
        }

        return response()->noContent();
    }
}
