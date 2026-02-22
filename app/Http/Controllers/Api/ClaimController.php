<?php

namespace App\Http\Controllers\Api;

use App\Models\Claim;
use App\Models\Hospital;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ClaimController extends BaseApiController
{
    // GET /api/claims — member's claim history
    public function index(Request $request): JsonResponse
    {
        $enrollee = auth('api')->user();

        $claims = Claim::where('enrollee_id', $enrollee->id)
                       ->with('hospital:id,name,lga')
                       ->orderByDesc('created_at')
                       ->paginate(20);

        return $this->paginated($claims, 'claims');
    }

    // GET /api/claims/{id}
    public function show(string $id): JsonResponse
    {
        $enrollee = auth('api')->user();

        $claim = Claim::where('id', $id)
                      ->where('enrollee_id', $enrollee->id)
                      ->with('hospital:id,name,lga,phone')
                      ->first();

        if (!$claim) return $this->notFound('Claim');
        return $this->success($claim);
    }

    // POST /api/claims
    public function store(Request $request): JsonResponse
    {
        $enrollee = auth('api')->user();

        if (!$enrollee->isActive()) {
            return $this->forbidden('Your enrollment is not active. Claims require an active enrollment.');
        }

        $validated = $request->validate([
            'hospital_id'    => ['required', 'string', 'exists:hospitals,id'],
            'date_of_service'=> ['required', 'date', 'before_or_equal:today'],
            'diagnosis'      => ['required', 'string', 'min:3', 'max:500'],
            'description'    => ['nullable', 'string', 'max:2000'],
            'amount'         => ['required', 'numeric', 'min:100'],
        ]);

        // Verify hospital is accredited
        $hospital = Hospital::where('id', $validated['hospital_id'])
                            ->where('is_accredited', true)
                            ->first();

        if (!$hospital) {
            return $this->error('This facility is not on the KGSHIA accredited list.', 400);
        }

        $claim = Claim::create([
            'claim_ref'       => Claim::generateRef(),
            'enrollee_id'     => $enrollee->id,
            'hospital_id'     => $validated['hospital_id'],
            'date_of_service' => $validated['date_of_service'],
            'diagnosis'       => $validated['diagnosis'],
            'description'     => $validated['description'] ?? null,
            'amount'          => (int) round($validated['amount'] * 100), // NGN → kobo
            'status'          => 'submitted',
        ]);

        AuditLog::record(
            $enrollee->id, 'enrollee',
            'CLAIM_SUBMITTED', 'claim',
            $claim->id,
            ['hospital' => $hospital->name, 'amount' => $claim->amount]
        );

        return $this->created([
            'claim_id'  => $claim->id,
            'claim_ref' => $claim->claim_ref,
            'status'    => $claim->status,
        ], 'Claim submitted successfully. You will be notified within 5 business days.');
    }
}
