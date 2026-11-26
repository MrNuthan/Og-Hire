<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function __construct(private readonly AuditService $audit)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query()
            ->with('actor')
            ->orderByDesc('id');

        if ($q = trim((string) $request->query('q', ''))) {
            $term = '%' . $q . '%';
            $query->where(function ($sub) use ($term): void {
                $sub->where('public_id', 'like', $term)
                    ->orWhere('action', 'like', $term)
                    ->orWhere('object_type', 'like', $term)
                    ->orWhere('object_id', 'like', $term)
                    ->orWhereHas('actor', fn ($a) => $a->where('name', 'like', $term)->orWhere('username', 'like', $term));
            });
        }

        if ($type = trim((string) $request->query('object_type', ''))) {
            $query->where('object_type', $type);
        }

        if ($action = trim((string) $request->query('action', ''))) {
            $query->where('action', $action);
        }

        if ($actorRef = trim((string) $request->query('user_id', ''))) {
            $query->whereHas('actor', function ($a) use ($actorRef): void {
                $a->where('public_id', $actorRef)
                    ->orWhere('username', $actorRef)
                    ->when(is_numeric($actorRef), fn ($a2) => $a2->orWhere('id', (int) $actorRef));
            });
        }

        if ($from = $request->query('from')) {
            $query->where('created_at', '>=', Carbon::parse((string) $from)->startOfDay());
        }

        if ($to = $request->query('to')) {
            $query->where('created_at', '<=', Carbon::parse((string) $to)->endOfDay());
        }

        $pageSize = max(1, min(100, (int) $request->query('page_size', 25)));
        $page = max(1, (int) $request->query('page', 1));
        $paginator = $query->paginate($pageSize, ['*'], 'page', $page);

        return response()->json([
            'count' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'page_size' => $paginator->perPage(),
            'num_pages' => max(1, $paginator->lastPage()),
            'results' => $paginator->getCollection()->map(fn (AuditLog $a) => $this->formatAudit($a))->values(),
        ]);
    }

    public function show(string $audit): JsonResponse
    {
        $model = AuditLog::query()
            ->with('actor')
            ->where('public_id', $audit)
            ->when(is_numeric($audit), fn ($q) => $q->orWhere('id', (int) $audit))
            ->firstOrFail();

        return response()->json($this->formatAudit($model));
    }

    private function formatAudit(AuditLog $a): array
    {
        $before = $a->before_json !== null ? $this->audit->redact($a->before_json) : null;
        $after = $a->after_json !== null ? $this->audit->redact($a->after_json) : null;

        return [
            'id' => $a->public_id,
            'at' => $a->created_at?->toIso8601String(),
            'actor' => $a->actor?->name ?? 'System',
            'actor_id' => $a->actor?->public_id,
            'action' => $a->action,
            'object_type' => $a->object_type,
            'object_id' => $a->object_id,
            'before' => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : '—',
            'after' => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : '—',
            'before_json' => $before,
            'after_json' => $after,
        ];
    }
}
