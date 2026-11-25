<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function getAuditLogs(Request $request)
    {
        $request->validate([
            'keyword' => 'nullable|string|max:100',
            'user_id' => 'nullable|integer',
            'action' => 'nullable|string|max:50',
            'auditable_type' => 'nullable|string|max:100',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'per_page' => 'nullable|integer|in:10,25,50,100',
            'page' => 'nullable|integer|min:1',
        ]);

        $logs = AuditLog::query()
            ->with('user:id,name,username')
            ->when($request->input('user_id'), fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->input('action'), fn ($q, $v) => $q->where('action', $v))
            ->when($request->input('auditable_type'), fn ($q, $v) => $q->where('auditable_type', $v))
            ->when($request->input('date_from'), fn ($q, $v) => $q->where('created_at', '>=', "{$v} 00:00:00"))
            ->when($request->input('date_to'), fn ($q, $v) => $q->where('created_at', '<=', "{$v} 23:59:59"))
            ->when($request->input('keyword'), fn ($q, $k) => $q->where(fn ($w) => $w->where('description', 'like', "%{$k}%")
                ->orWhere('auditable_id', is_numeric($k) ? (int) $k : -1)))
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'logs' => $logs->getCollection()->map(fn (AuditLog $l) => [
                'id' => $l->id,
                'action' => $l->action,
                'auditable_type' => $l->auditable_type,
                'auditable_id' => $l->auditable_id,
                'description' => $l->description,
                'old_values' => $l->old_values,
                'new_values' => $l->new_values,
                'ip_address' => $l->ip_address,
                'user' => $l->user?->only(['id', 'name', 'username']),
                'created_at' => $l->created_at,
            ]),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'types' => AuditLog::query()->whereNotNull('auditable_type')->distinct()->orderBy('auditable_type')->pluck('auditable_type'),
            'meta' => $this->paginationMeta($logs),
        ], 200);
    }
}
