<?php

namespace App\Http\Controllers\Api;

use App\Models\{Enrollee, Hospital, Claim};
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UssdController extends BaseApiController
{
    /**
     * POST /api/ussd
     * Africa's Talking sends: sessionId, serviceCode, phoneNumber, text
     * We respond with plain text prefixed CON (continue) or END (terminal)
     */
    public function handle(Request $request): Response
    {
        $phone  = $this->normalisePhone($request->input('phoneNumber', ''));
        $text   = trim($request->input('text', ''));
        $parts  = $text === '' ? [] : explode('*', $text);
        $level  = count($parts);

        $response = match (true) {
            $text === ''      => $this->mainMenu(),
            $text === '1'     => $this->enrollmentStatus($phone),
            $text === '2'     => $this->hospitalZoneMenu(),
            $text === '2*1'   => $this->hospitalsInLga('Lokoja'),
            $text === '2*2'   => $this->hospitalsInLga('Okene'),
            $text === '2*3'   => $this->hospitalsInLga('Ankpa'),
            $text === '2*4'   => $this->hospitalsInLga('Dekina'),
            $text === '2*5'   => $this->hospitalsInLga('Kabba'),
            $text === '2*6'   => $this->hospitalsInLga('Idah'),
            $text === '3'     => "CON Check Claim Status\nEnter your Claim Reference\n(e.g. CLM-2026-00001):",
            str_starts_with($text, '3*') && $level === 2 => $this->claimStatus($parts[1]),
            $text === '4'     => $this->enrollmentInfoMenu(),
            $text === '4*1'   => $this->howToEnroll(),
            $text === '4*2'   => $this->enrollmentCost(),
            $text === '4*3'   => $this->whoCanEnroll(),
            $text === '4*4'   => $this->benefitsCovered(),
            $text === '5'     => $this->contactInfo(),
            default           => $this->invalidOption(),
        };

        return response($response, 200, ['Content-Type' => 'text/plain']);
    }

    // ── Menu responses ────────────────────────────────────────

    private function mainMenu(): string
    {
        return "CON Welcome to KGSHIA (*889#)\nKogi State Health Insurance\n\n1. Check enrollment status\n2. Find accredited hospital\n3. Check claim status\n4. Enrollment information\n5. Contact KGSHIA";
    }

    private function enrollmentStatus(string $phone): string
    {
        $enrollee = Enrollee::where('phone', $phone)->with('plan')->first();

        if (!$enrollee) {
            return "END No enrollment found for this number.\n\nTo enroll, visit kgshia.ng\nor call 0800-KGSHIA (free)";
        }

        $expiry = $enrollee->expires_at?->format('d M Y') ?? 'N/A';
        $bCount = $enrollee->beneficiaries()->count();

        return "END Enrollment Status\n────────────────\nID: {$enrollee->enrollee_id}\nName: {$enrollee->first_name} {$enrollee->last_name}\nPlan: {$enrollee->plan->name}\nStatus: " . strtoupper($enrollee->status) . "\nExpires: {$expiry}\nBeneficiaries: {$bCount}";
    }

    private function hospitalZoneMenu(): string
    {
        return "CON Find Accredited Hospital\nSelect your LGA zone:\n\n1. Lokoja\n2. Okene\n3. Ankpa\n4. Dekina\n5. Kabba/Bunu\n6. Idah";
    }

    private function hospitalsInLga(string $lga): string
    {
        $hospitals = Hospital::accredited()
                             ->byLga($lga)
                             ->take(4)
                             ->get(['name', 'phone', 'hours']);

        if ($hospitals->isEmpty()) {
            return "END No accredited hospitals found\nin {$lga}.\n\nCall 0800-KGSHIA for help.";
        }

        $lines = ["END Hospitals in {$lga}:"];
        foreach ($hospitals as $i => $h) {
            $lines[] = ($i + 1) . ". {$h->name}";
            $lines[] = "   Tel: {$h->phone}";
            $lines[] = "   {$h->hours}";
        }
        return implode("\n", $lines);
    }

    private function claimStatus(string $ref): string
    {
        $ref   = strtoupper(trim($ref));
        $claim = Claim::where('claim_ref', $ref)->with('hospital:id,name')->first();

        if (!$claim) {
            return "END Claim '{$ref}' not found.\nCheck the reference and try again.\n\nHelp: 0800-KGSHIA";
        }

        $statusMap = [
            'submitted'    => 'Submitted - awaiting review',
            'under_review' => 'Under review',
            'approved'     => 'Approved',
            'rejected'     => 'Rejected',
            'paid'         => 'Paid',
        ];

        return "END Claim: {$claim->claim_ref}\nHospital: {$claim->hospital->name}\nDate: {$claim->date_of_service->format('d M Y')}\nAmount: NGN" . number_format($claim->amount / 100) . "\nStatus: " . ($statusMap[$claim->status] ?? $claim->status);
    }

    private function enrollmentInfoMenu(): string
    {
        return "CON Enrollment Information\n\n1. How to enroll online\n2. Enrollment cost\n3. Who can enroll\n4. Benefits covered";
    }

    private function howToEnroll(): string
    {
        return "END Enroll Online:\n1. Visit kgshia.ng\n2. Click 'Enroll Now'\n3. Choose your plan\n4. Fill your details\n5. Pay with card or USSD\n6. Download your e-ID card\n\nHelp: 0800-KGSHIA";
    }

    private function enrollmentCost(): string
    {
        return "END Enrollment Cost:\nCivil Servant:\n  NGN2,500/month\n  (NGN30,000/year)\n\nTISHIP Student:\n  NGN500/semester\n\nInformal Sector:\n  NGN1,500/month\n  (covers family of 5)\n\nPay at kgshia.ng";
    }

    private function whoCanEnroll(): string
    {
        return "END Who Can Enroll:\n1. Kogi State Civil Servants\n2. Tertiary students (TISHIP)\n3. Informal sector workers\n   (traders, farmers,\n    artisans)\n\nAll Kogi State residents\nare eligible.";
    }

    private function benefitsCovered(): string
    {
        return "END Benefits Covered:\n- Outpatient & inpatient care\n- Surgery & specialist care\n- Maternal & child health\n- Essential medicines\n- Lab tests & X-rays\n- Emergency care 24/7\n- 200+ accredited facilities";
    }

    private function contactInfo(): string
    {
        return "END Contact KGSHIA:\nPhone: 0800-KGSHIA (free)\nWhatsApp: +234 800 KGSHIA\nEmail: info@kgshia.ng\nWebsite: kgshia.ng\nOffice: KGSHIA House, Lokoja\nHours: Mon-Fri 8am-5pm";
    }

    private function invalidOption(): string
    {
        return "CON Invalid option. Please try again.\n\n1. Check enrollment status\n2. Find accredited hospital\n3. Check claim status\n4. Enrollment information\n5. Contact KGSHIA";
    }

    // ── Helpers ───────────────────────────────────────────────

    private function normalisePhone(string $phone): string
    {
        // Africa's Talking sends +234XXXXXXXXXX → convert to 0XXXXXXXXXX
        return preg_replace('/^\+234/', '0', $phone);
    }
}
