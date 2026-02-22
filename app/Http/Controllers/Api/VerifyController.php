<?php

namespace App\Http\Controllers\Api;

use App\Models\Enrollee;
use Illuminate\Http\JsonResponse;

class VerifyController extends BaseApiController
{
    // GET /api/verify/{enrolleeId} — hospitals verify members
    public function verify(string $enrolleeId): JsonResponse
    {
        $enrollee = Enrollee::where('enrollee_id', $enrolleeId)
                            ->with(['plan:id,name', 'beneficiaries:id,enrollee_id,first_name,last_name,relationship'])
                            ->first();

        if (!$enrollee) {
            return $this->error('Member not found. Please check the enrollment ID.', 404);
        }

        // Return only what a hospital needs — no personal data
        return $this->success([
            'enrollee_id'   => $enrollee->enrollee_id,
            'full_name'     => $enrollee->full_name,
            'status'        => $enrollee->status,
            'is_active'     => $enrollee->isActive(),
            'plan_name'     => $enrollee->plan?->name,
            'lga'           => $enrollee->lga,
            'expires_at'    => $enrollee->expires_at?->format('d M Y'),
            'beneficiaries' => $enrollee->beneficiaries->map(fn($b) => [
                'name'         => $b->full_name,
                'relationship' => $b->relationship,
            ]),
        ]);
    }
}
