<?php

namespace App\Services;

use App\Models\Enrollee;
use Illuminate\Support\Facades\{Http, Log};

class EnrollmentService
{
    // Generate a unique, human-readable enrollee ID
    public function generateEnrolleeId(): string
    {
        do {
            $timestamp = substr((string) now()->timestamp, -8);
            $random    = str_pad(rand(0, 99), 2, '0', STR_PAD_LEFT);
            $id        = "KGS{$timestamp}{$random}";
        } while (Enrollee::where('enrollee_id', $id)->exists());

        return $id;
    }

    // Verify NIN with NIMC API
    // In production: set NIMC_VERIFY_NIN=true and NIMC_API_KEY in .env
    public function verifyNin(string $nin): array
    {
        if (!config('services.nimc.verify', false)) {
            // Sandbox mode — accept all NINs
            return ['verified' => true, 'name' => null];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.nimc.api_key'),
                'Content-Type'  => 'application/json',
            ])->post(config('services.nimc.url') . '/verify', ['nin' => $nin]);

            if ($response->successful() && $response->json('status') === 'success') {
                $data = $response->json('data');
                return [
                    'verified'   => true,
                    'name'       => trim(($data['firstname'] ?? '') . ' ' . ($data['lastname'] ?? '')),
                    'dob'        => $data['birthdate'] ?? null,
                    'gender'     => $data['gender'] ?? null,
                ];
            }

            return ['verified' => false, 'reason' => 'NIN could not be verified.'];
        } catch (\Exception $e) {
            Log::warning('NIMC NIN verification failed', ['nin' => substr($nin, 0, 4) . '***', 'error' => $e->getMessage()]);
            // Gracefully degrade — don't block enrollment if NIMC is down
            return ['verified' => true, 'degraded' => true];
        }
    }
}
