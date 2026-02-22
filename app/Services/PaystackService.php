<?php

namespace App\Services;

use Illuminate\Support\Facades\{Http, Log};

class PaystackService
{
    private string $secretKey;
    private string $baseUrl;

    public function __construct()
    {
        $this->secretKey = config('services.paystack.secret_key');
        $this->baseUrl   = config('services.paystack.url', 'https://api.paystack.co');
    }

    // Verify a transaction by reference
    public function verifyTransaction(string $reference): array
    {
        try {
            $response = Http::withToken($this->secretKey)
                            ->get("{$this->baseUrl}/transaction/verify/{$reference}");

            if ($response->failed()) {
                Log::error('Paystack verify failed', ['ref' => $reference, 'status' => $response->status()]);
                return ['success' => false, 'status' => 'failed'];
            }

            $data = $response->json('data');
            return [
                'success'   => true,
                'status'    => $data['status'],
                'amount'    => $data['amount'],
                'currency'  => $data['currency'],
                'reference' => $data['reference'],
                'channel'   => $data['channel'],
                'paid_at'   => $data['paid_at'] ?? null,
                'metadata'  => $data['metadata'] ?? [],
            ];
        } catch (\Exception $e) {
            Log::error('Paystack verify exception', ['error' => $e->getMessage()]);
            return ['success' => false, 'status' => 'error', 'message' => $e->getMessage()];
        }
    }

    // Initialise a new transaction (for server-side initiation)
    public function initializeTransaction(array $data): array
    {
        try {
            $response = Http::withToken($this->secretKey)
                            ->post("{$this->baseUrl}/transaction/initialize", [
                                'email'     => $data['email'],
                                'amount'    => $data['amount'],   // in kobo
                                'reference' => $data['reference'],
                                'currency'  => 'NGN',
                                'metadata'  => $data['metadata'] ?? [],
                                'callback_url' => config('app.url') . '/payment/callback',
                            ]);

            if ($response->failed()) {
                return ['success' => false];
            }

            return [
                'success'          => true,
                'authorization_url'=> $response->json('data.authorization_url'),
                'reference'        => $response->json('data.reference'),
                'access_code'      => $response->json('data.access_code'),
            ];
        } catch (\Exception $e) {
            Log::error('Paystack initialize exception', ['error' => $e->getMessage()]);
            return ['success' => false];
        }
    }

    // Validate webhook signature
    public function validateWebhookSignature(string $payload, string $signature): bool
    {
        $computed = hash_hmac('sha512', $payload, $this->secretKey);
        return hash_equals($computed, $signature);
    }
}
