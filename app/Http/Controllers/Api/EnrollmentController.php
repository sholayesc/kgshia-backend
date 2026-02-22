<?php

namespace App\Http\Controllers\Api;

use App\Models\Enrollee;
use App\Models\Plan;
use App\Models\Transaction;
use App\Models\AuditLog;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnrollmentController extends BaseApiController
{
    public function __construct(private EnrollmentService $enrollmentService) {}

    // ── GET /api/enrollment/check?nin=XXX&type=civil_servant ──

    public function checkEligibility(Request $request): JsonResponse
    {
        $request->validate([
            'nin'  => ['required', 'string', 'size:11', 'regex:/^\d+$/'],
            'type' => ['required', 'in:civil_servant,tiship,informal_sector'],
        ]);

        // Check for duplicate NIN
        $existing = Enrollee::where('nin', $request->nin)->first();
        if ($existing) {
            return $this->success([
                'eligible' => false,
                'reason'   => 'A member with this NIN is already enrolled.',
                'status'   => $existing->status,
            ]);
        }

        // NIN verification — calls NIMC API in production
        $nimcResult = $this->enrollmentService->verifyNin($request->nin);

        return $this->success([
            'eligible'     => true,
            'nin_verified' => $nimcResult['verified'],
            'nin_name'     => $nimcResult['name'] ?? null, // from NIMC if available
        ]);
    }

    // ── POST /api/enrollment ──────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name'   => ['required', 'string', 'min:2', 'max:100'],
            'last_name'    => ['required', 'string', 'min:2', 'max:100'],
            'nin'          => ['required', 'string', 'size:11', 'regex:/^\d+$/', 'unique:enrollees,nin'],
            'phone'        => ['required', 'string', 'regex:/^0[789][01]\d{8}$/', 'unique:enrollees,phone'],
            'email'        => ['nullable', 'email', 'max:255'],
            'date_of_birth'=> ['nullable', 'date', 'before:today'],
            'gender'       => ['nullable', 'in:M,F,OTHER'],
            'address'      => ['nullable', 'string', 'max:500'],
            'type'         => ['required', 'in:civil_servant,tiship,informal_sector'],
            'lga'          => ['required', 'string', 'min:2'],
            'ministry'     => ['nullable', 'string'],
            'institution'  => ['nullable', 'string'],
            'beneficiaries'=> ['nullable', 'array', 'max:4'],
            'beneficiaries.*.first_name'   => ['required_with:beneficiaries', 'string'],
            'beneficiaries.*.last_name'    => ['required_with:beneficiaries', 'string'],
            'beneficiaries.*.relationship' => ['required_with:beneficiaries', 'in:spouse,child,parent,sibling'],
            'beneficiaries.*.date_of_birth'=> ['nullable', 'date'],
            'beneficiaries.*.nin'          => ['nullable', 'string', 'size:11'],
        ]);

        // Find plan by type slug
        $plan = Plan::where('slug', str_replace('_', '-', $validated['type']))->first();
        if (!$plan) {
            return $this->error('Invalid plan type.', 400);
        }

        try {
            $result = DB::transaction(function () use ($validated, $plan) {
                // Generate unique enrollee ID
                $enrolleeId = $this->enrollmentService->generateEnrolleeId();
                $reference  = "KGSHIA-{$enrolleeId}-" . now()->timestamp;

                // Create enrollee
                $enrollee = Enrollee::create([
                    'enrollee_id'  => $enrolleeId,
                    'nin'          => $validated['nin'],
                    'first_name'   => $validated['first_name'],
                    'last_name'    => $validated['last_name'],
                    'phone'        => $validated['phone'],
                    'email'        => $validated['email'] ?? null,
                    'date_of_birth'=> $validated['date_of_birth'] ?? null,
                    'gender'       => $validated['gender'] ?? null,
                    'address'      => $validated['address'] ?? null,
                    'type'         => $validated['type'],
                    'lga'          => $validated['lga'],
                    'ministry'     => $validated['ministry'] ?? null,
                    'institution'  => $validated['institution'] ?? null,
                    'plan_id'      => $plan->id,
                    'status'       => 'pending_payment',
                ]);

                // Create beneficiaries
                foreach ($validated['beneficiaries'] ?? [] as $bData) {
                    $enrollee->beneficiaries()->create($bData);
                }

                // Create pending transaction
                $transaction = Transaction::create([
                    'enrollee_id' => $enrollee->id,
                    'amount'      => $plan->price_annual,
                    'currency'    => 'NGN',
                    'reference'   => $reference,
                    'status'      => 'pending',
                ]);

                AuditLog::record(
                    $enrollee->id, 'enrollee',
                    'ENROLLMENT_INITIATED', 'enrollee',
                    $enrollee->id,
                    ['plan_id' => $plan->id, 'lga' => $validated['lga']]
                );

                return compact('enrollee', 'transaction', 'plan', 'reference');
            });

            return $this->created([
                'enrollee_id' => $result['enrollee']->enrollee_id,
                'payment'     => [
                    'reference'          => $result['reference'],
                    'amount'             => $result['plan']->price_annual,
                    'amount_ngn'         => $result['plan']->price_annual / 100,
                    'currency'           => 'NGN',
                    'email'              => $validated['email'] ?? "{$validated['phone']}@kgshia.ng",
                    'paystack_public_key' => config('services.paystack.public_key'),
                    'metadata'           => [
                        'enrollee_id' => $result['enrollee']->id,
                        'plan_id'     => $result['plan']->id,
                        'plan_name'   => $result['plan']->name,
                    ],
                ],
            ], 'Enrollment initiated. Proceed to payment.');

        } catch (\Exception $e) {
            report($e);
            return $this->error('Enrollment failed. Please try again.', 500);
        }
    }
}
