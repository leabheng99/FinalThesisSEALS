<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Standard pagination block returned by every list endpoint.
     */
    protected function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }

    /**
     * Branch filter for lists and reports: a branch-limited user always gets their own branch,
     * whatever branch_id they send; other users get the branch_id they asked for (or all).
     */
    protected function branchFilter(Request $request): ?int
    {
        $scope = $request->user()->branchScope();
        if ($scope !== null) {
            return $scope;
        }
        return $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
    }

    /**
     * 403 when the record belongs to a branch the user may not work with.
     */
    protected function authorizeBranch(Request $request, int|string|null $branchId): void
    {
        if (!$request->user()->canAccessBranch($branchId)) {
            abort(403, 'This record belongs to another branch.');
        }
    }
}
