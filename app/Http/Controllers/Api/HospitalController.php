<?php

namespace App\Http\Controllers\Api;

use App\Models\Hospital;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class HospitalController extends BaseApiController
{
    // GET /api/hospitals — searchable, filterable, paginated
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'lga'    => ['nullable', 'string'],
            'type'   => ['nullable', 'string'],
            'page'   => ['nullable', 'integer', 'min:1'],
            'limit'  => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Hospital::accredited()->orderBy('name');

        if ($search = $request->search) {
            $query->search($search);
        }

        if ($lga = $request->lga) {
            $query->byLga($lga);
        }

        if ($type = $request->type) {
            $query->byType(strtolower($type));
        }

        $limit    = (int) ($request->limit ?? 20);
        $hospitals = $query->paginate($limit);

        return $this->paginated($hospitals, 'hospitals');
    }

    // GET /api/hospitals/lgas — distinct LGAs
    public function lgas(): JsonResponse
    {
        $lgas = Hospital::accredited()
                        ->distinct()
                        ->pluck('lga')
                        ->sort()
                        ->values();

        return $this->success($lgas);
    }

    // GET /api/hospitals/{id}
    public function show(string $id): JsonResponse
    {
        $hospital = Hospital::accredited()->findOrFail($id);
        return $this->success($hospital);
    }
}
