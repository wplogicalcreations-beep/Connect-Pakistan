<?php

namespace App\Services;

use App\Models\CoworkingSpace;

class CoworkingSpaceService
{
    public function listing($request)
    {
        $records = $request->per_page ?? 10;
        $sortBy = $request->sort_by ?? 'id';
        $sortOrder = strtolower((string) $request->sort_order) === 'asc' ? 'asc' : 'desc';

        return CoworkingSpace::published()->with('images')->applyFilter($request)
            ->orderBy($sortBy, $sortOrder)
            ->paginate($records)
            ->withQueryString();
    }

}
