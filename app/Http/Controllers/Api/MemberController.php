<?php

namespace App\Http\Controllers\Api;

use App\Models\Beneficiary;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MemberController extends BaseApiController
{
    // GET /api/member/profile
    public function profile(): JsonResponse
    {
        $enrollee = auth('api')->user()
                               ->load(['plan', 'beneficiaries']);

        return $this->success([
            'id'             => $enrollee->id,
            'enrollee_id'    => $enrollee->enrollee_id,
            'first_name'     => $enrollee->first_name,
            'last_name'      => $enrollee->last_name,
            'phone'          => $enrollee->phone,
            'email'          => $enrollee->email,
            'lga'            => $enrollee->lga,
            'ministry'       => $enrollee->ministry,
            'institution'    => $enrollee->institution,
            'type'           => $enrollee->type,
            'status'         => $enrollee->status,
            'plan'           => $enrollee->plan,
            'activated_at'   => $enrollee->activated_at?->toISOString(),
            'expires_at'     => $enrollee->expires_at?->toISOString(),
            'days_to_expiry' => $enrollee->days_to_expiry,
            'beneficiaries'  => $enrollee->beneficiaries,
        ]);
    }

    // PATCH /api/member/profile
    public function updateProfile(Request $request): JsonResponse
    {
        $enrollee = auth('api')->user();

        $validated = $request->validate([
            'email'   => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone'   => [
                'nullable',
                'regex:/^0[789][01]\d{8}$/',
                "unique:enrollees,phone,{$enrollee->id}",
            ],
        ]);

        $enrollee->update(array_filter($validated, fn($v) => !is_null($v)));

        AuditLog::record($enrollee->id, 'enrollee', 'PROFILE_UPDATED', 'enrollee', $enrollee->id);

        return $this->success($enrollee->fresh(), 'Profile updated successfully.');
    }

    // GET /api/member/id-card — JSON representation
    public function idCard(): JsonResponse
    {
        $enrollee = auth('api')->user()->load(['plan', 'beneficiaries']);

        $verifyUrl = config('app.url') . "/verify/{$enrollee->enrollee_id}";

        return $this->success([
            'enrollee_id'    => $enrollee->enrollee_id,
            'full_name'      => $enrollee->full_name,
            'phone'          => $enrollee->phone,
            'lga'            => $enrollee->lga,
            'plan_name'      => $enrollee->plan?->name,
            'status'         => $enrollee->status,
            'issued_at'      => $enrollee->activated_at?->format('d M Y'),
            'expires_at'     => $enrollee->expires_at?->format('d M Y'),
            'beneficiaries'  => $enrollee->beneficiaries->map(fn($b) => [
                'name'         => $b->full_name,
                'relationship' => $b->relationship,
            ]),
            'verify_url'     => $verifyUrl,
            'qr_code_svg'    => base64_encode(QrCode::format('svg')->size(180)->generate($verifyUrl)),
        ]);
    }

    // GET /api/member/id-card/pdf — generate and stream PDF
    public function idCardPdf(): Response
    {
        $enrollee = auth('api')->user()->load(['plan', 'beneficiaries']);

        $verifyUrl = config('app.url') . "/verify/{$enrollee->enrollee_id}";
        $qrCode    = base64_encode(QrCode::format('svg')->size(150)->generate($verifyUrl));

        $pdf = Pdf::loadView('pdfs.id-card', compact('enrollee', 'qrCode', 'verifyUrl'))
                  ->setPaper([0, 0, 243, 153], 'landscape'); // Standard ID card size (mm → points)

        AuditLog::record($enrollee->id, 'enrollee', 'ID_CARD_DOWNLOADED', 'enrollee', $enrollee->id);

        return $pdf->stream("KGSHIA-ID-{$enrollee->enrollee_id}.pdf");
    }

    // GET /api/member/beneficiaries
    public function beneficiaries(): JsonResponse
    {
        $enrollee = auth('api')->user();
        return $this->success($enrollee->beneficiaries()->get());
    }

    // POST /api/member/beneficiaries
    public function addBeneficiary(Request $request): JsonResponse
    {
        $enrollee = auth('api')->user();

        if ($enrollee->beneficiaries()->count() >= 4) {
            return $this->error('Maximum of 4 beneficiaries allowed per enrollment.', 400);
        }

        $validated = $request->validate([
            'first_name'    => ['required', 'string', 'min:2'],
            'last_name'     => ['required', 'string', 'min:2'],
            'relationship'  => ['required', 'in:spouse,child,parent,sibling'],
            'date_of_birth' => ['nullable', 'date'],
            'nin'           => ['nullable', 'string', 'size:11'],
        ]);

        $beneficiary = $enrollee->beneficiaries()->create($validated);

        return $this->created($beneficiary, 'Beneficiary added successfully.');
    }

    // DELETE /api/member/beneficiaries/{id}
    public function removeBeneficiary(string $id): JsonResponse
    {
        $enrollee    = auth('api')->user();
        $beneficiary = Beneficiary::where('id', $id)
                                  ->where('enrollee_id', $enrollee->id)
                                  ->first();

        if (!$beneficiary) return $this->notFound('Beneficiary');

        $beneficiary->delete();

        return $this->success(null, 'Beneficiary removed.');
    }
}
