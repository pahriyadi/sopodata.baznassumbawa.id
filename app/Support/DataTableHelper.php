<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataTableHelper
{
    /**
     * Handle standard DataTables server-side pagination, search, and ordering.
     *
     * @param  array<int, string>  $searchableColumns
     * @param  array<int, string|null>  $orderableColumns
     */
    public static function make(
        Request $request,
        Builder $query,
        array $searchableColumns,
        array $orderableColumns,
        callable $rowMapper,
        ?callable $searchCallback = null
    ): JsonResponse {
        $recordsTotal = (clone $query)->count();

        $searchValue = trim((string) data_get($request->input('search'), 'value', ''));
        if ($searchValue !== '') {
            $query->where(function (Builder $q) use ($searchableColumns, $searchValue, $searchCallback) {
                foreach ($searchableColumns as $col) {
                    $q->orWhere($col, 'like', "%{$searchValue}%");
                }
                if ($searchCallback) {
                    $searchCallback($q, $searchValue);
                }
            });
        }

        $recordsFiltered = (clone $query)->count();

        $orderColIdx = (int) data_get($request->input('order'), '0.column', 0);
        $orderDir = strtolower((string) data_get($request->input('order'), '0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (isset($orderableColumns[$orderColIdx]) && $orderableColumns[$orderColIdx] !== null) {
            $query->orderBy($orderableColumns[$orderColIdx], $orderDir);
        } else {
            $query->latest();
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        if ($length > 0 && $length <= 100) {
            $query->skip($start)->take($length);
        } elseif ($length > 100) {
            $query->skip($start)->take(100);
        }

        $rows = $query->get()->map($rowMapper)->values();

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ]);
    }
}
