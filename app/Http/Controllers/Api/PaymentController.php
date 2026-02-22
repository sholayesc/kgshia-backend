<?php

namespace App\Http\Controllers\Api;

use App\Models\Transaction;
use App\Models\Enrollee;
use App\Models\AuditLog;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends BaseApiController
{
    public function __construct(private PaystackService $paystack) {}

    // POST /api/payment/verify — called from frontend after Paystack redirect
    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'reference' => ['required', 'string'],
        ]);

        $transaction = Transaction::where('reference', $request->reference)
                                  ->with('enrollee')
                                  ->first();

        if (!$transaction) {
            return $this->notFound('Transaction');
        }

        if ($transaction->status === 'success') {
            return $this->success([
                'enrollee_id'  => $transaction->enrollee->enrollee_id,
                'status'       => 'active',
                'id_card_url'  => '/api/member/id-card',
            ], 'Payment already verified. Enrollment is active.');
        }

        // Verify with Paystack API
        $result = $this->paystack->verifyTransaction($request->reference);

        if (!$result['success'] || $result['status'] !== 'success') {
            return $this->error(
                'Payment not confirmed. Status: ' . ($result['status'] ?? 'unknown'),
                400
            );
        }

        $enrollee = $this->activateEnrollment($transaction);

        return $this->success([
            'enrollee_id' => $enrollee->enrollee_id,
            'status'      => 'active',
            'id_card_url' => '/api/member/id-card',
        ], 'Payment verified! Your enrollment is now active. Welcome to KGSHIA!');
    }

    // POST /api/payment/webhook — Paystack sends events here
    public function webhook(Request $request): \Illuminate\Http\Response
    {
        // Verify Paystack signature
        $signature = $request->header('x-paystack-signature');
        $computed  = hash_hmac('sha512', $request->getContent(), config('services.paystack.secret_key'));

        if (!$signature || !hash_equals($computed, $signature)) {
            Log::warning('KGSHIA: Invalid Paystack webhook signature');
            return response('Invalid signature', 400);
        }

        $event = $request->input('event');
        $data  = $request->input('data');

        Log::info('KGSHIA Paystack webhook', ['event' => $event, 'ref' => $data['reference'] ?? null]);

        if ($event === 'charge.success') {
            $transaction = Transaction::where('reference', $data['reference'])
                                      ->where('status', 'pending')
                                      ->first();

            if ($transaction) {
                $this->activateEnrollment($transaction);
            }
        }

        return response('OK', 200);
    }

    // ── Shared activation logic ───────────────────────────────

    private function activateEnrollment(Transaction $transaction): Enrollee
    {
        return DB::transaction(function () use ($transaction) {
            $transaction->update([
                'status'      => 'success',
                'verified_at' => now(),
            ]);

            $enrollee = Enrollee::find($transaction->enrollee_id);
            $enrollee->update([
                'status'       => 'active',
                'activated_at' => now(),
                'expires_at'   => now()->addYear(),
            ]);

            AuditLog::record(
                $enrollee->id, 'system',
                'ENROLLMENT_ACTIVATED', 'enrollee',
                $enrollee->id,
                ['reference' => $transaction->reference, 'amount' => $transaction->amount]
            );

            // Send welcome email (queued)
            // SendWelcomeEmail::dispatch($enrollee);

            return $enrollee;
        });
    }
}
