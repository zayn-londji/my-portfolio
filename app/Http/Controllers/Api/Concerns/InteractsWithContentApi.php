<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

trait InteractsWithContentApi
{
    /**
     * @param  array<string, mixed>  $extra
     */
    protected function auditMutation(
        Request $request,
        string $action,
        string $resource,
        string|int $identifier,
        array $extra = []
    ): void {
        $token = $request->user()?->currentAccessToken();
        $tokenName = is_object($token) && property_exists($token, 'name')
            ? $token->name
            : null;

        Log::info('api.content.mutated', array_merge([
            'user_id' => $request->user()?->id,
            'token_name' => $tokenName,
            'action' => $action,
            'resource' => $resource,
            'identifier' => $identifier,
            'ip' => $request->ip(),
        ], $extra));
    }

    protected function adminUrl(string $resourcePath, int $id): string
    {
        $prefix = trim((string) config('app.admin_path'), '/');

        return url('/'.$prefix.'/'.trim($resourcePath, '/').'/'.$id.'/edit');
    }

    /**
     * @param  array<string, mixed>  $report
     * @return array<string, mixed>
     */
    protected function summarizeSeo(array $report): array
    {
        return [
            'score' => $report['score'] ?? 0,
            'grade' => $report['grade'] ?? null,
            'passed_count' => $report['passed_count'] ?? 0,
            'total_count' => $report['total_count'] ?? 0,
            'metrics' => $report['metrics'] ?? [],
            'issues' => collect($report['checks'] ?? [])
                ->where('ok', false)
                ->pluck('label')
                ->values()
                ->all(),
        ];
    }

    /**
     * @return list<string>
     */
    protected function normalizeSimpleList(mixed $items, string $objectKey): array
    {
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
    }

    protected function ensureCanPublish(Request $request, string $gate = 'api-content-publish'): void
    {
        abort_unless(
            Gate::forUser($request->user())->allows($gate),
            403,
            'Ce token ne possède pas la permission de publication. Créez le contenu en brouillon ou utilisez un token autorisé.'
        );
    }
}
