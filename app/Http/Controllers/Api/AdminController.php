<?php

namespace App\Http\Controllers\Api;

use App\Models\{Admin, Enrollee, Hospital, Claim, Transaction, AuditLog};
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\{DB, Hash};

class AdminController extends BaseApiController
{
    // ── Admin Login ───────────────────────────────────────────

    public function login(Request $request): JsonResponse
    {
        return (new AuthController())->adminLogin($request);
    }

    public function logout(): JsonResponse
    {
        return (new AuthController())->logout();
    }

    // ── Dashboard Statistics ──────────────────────────────────

    public function stats(): JsonResponse
    {
        $monthStart     = now()->startOfMonth();
        $lastMonthStart = now()->subMonth()->startOfMonth();
        $lastMonthEnd   = now()->subMonth()->endOfMonth();

        [$totalEnrollees, $activeEnrollees, $pendingEnrollees, $newThisMonth] = [
            Enrollee::count(),
            Enrollee::where('status', 'active')->count(),
            Enrollee::where('status', 'pending_payment')->count(),
            Enrollee::where('created_at', '>=', $monthStart)->count(),
        ];

        $byType = Enrollee::selectRaw('type, count(*) as count')
                          ->groupBy('type')
                          ->pluck('count', 'type');

        [$totalClaims, $pendingClaims, $approvedClaims, $paidClaims] = [
            Claim::count(),
            Claim::whereIn('status', ['submitted', 'under_review'])->count(),
            Claim::where('status', 'approved')->count(),
            Claim::where('status', 'paid')->count(),
        ];

        $totalHospitals     = Hospital::where('is_accredited', true)->count();
        $revTotal           = Transaction::where('status', 'success')->sum('amount');
        $revThisMonth       = Transaction::where('status', 'success')->where('created_at', '>=', $monthStart)->sum('amount');
        $revLastMonth       = Transaction::where('status', 'success')->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->sum('amount');
        $revGrowth          = $revLastMonth > 0 ? round(($revThisMonth - $revLastMonth) / $revLastMonth * 100, 1) : null;

        return $this->success([
            'enrollees' => [
                'total'   => $totalEnrollees,
                'active'  => $activeEnrollees,
                'pending' => $pendingEnrollees,
                'new_this_month' => $newThisMonth,
            ],
            'by_type'   => $byType,
            'hospitals' => ['total' => $totalHospitals],
            'claims'    => [
                'total'    => $totalClaims,
                'pending'  => $pendingClaims,
                'approved' => $approvedClaims,
                'paid'     => $paidClaims,
            ],
            'revenue'   => [
                'total'      => round($revTotal / 100, 2),
                'this_month' => round($revThisMonth / 100, 2),
                'last_month' => round($revLastMonth / 100, 2),
                'growth_pct' => $revGrowth,
                'currency'   => 'NGN',
            ],
        ]);
    }

    // ── Enrollees ─────────────────────────────────────────────

    public function enrollees(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:pending_payment,active,suspended,expired'],
            'type'   => ['nullable', 'in:civil_servant,tiship,informal_sector'],
            'lga'    => ['nullable', 'string'],
            'search' => ['nullable', 'string'],
            'limit'  => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Enrollee::with('plan:id,name')
                         ->withCount(['beneficiaries', 'claims'])
                         ->orderByDesc('created_at');

        if ($status = $request->status) $query->where('status', $status);
        if ($type   = $request->type)   $query->where('type', $type);
        if ($lga    = $request->lga)    $query->where('lga', 'like', "%{$lga}%");
        if ($search = $request->search) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name',  'like', "%{$search}%")
                  ->orWhere('phone',      'like', "%{$search}%")
                  ->orWhere('enrollee_id','like', "%{$search}%");
            });
        }

        $enrollees = $query->paginate($request->limit ?? 20);

        // Strip NIN from list response
        $enrollees->getCollection()->makeHidden('nin');

        return $this->paginated($enrollees, 'enrollees');
    }

    public function showEnrollee(string $id): JsonResponse
    {
        $enrollee = Enrollee::with(['plan', 'beneficiaries', 'claims' => fn($q) => $q->latest()->take(10), 'transactions' => fn($q) => $q->latest()->take(5)])
                            ->findOrFail($id);

        $enrollee->makeHidden('nin'); // expose NIN only for specific admin roles
        return $this->success($enrollee);
    }

    public function updateEnrollee(Request $request, string $id): JsonResponse
    {
        $enrollee  = Enrollee::findOrFail($id);
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,expired'],
            'notes'  => ['nullable', 'string'],
        ]);

        $enrollee->update(['status' => $validated['status']]);

        AuditLog::record(
            auth('api')->id(), 'admin',
            'ENROLLEE_STATUS_UPDATED', 'enrollee',
            $id,
            ['new_status' => $validated['status'], 'notes' => $validated['notes'] ?? null]
        );

        return $this->success($enrollee, 'Enrollee status updated.');
    }

    // ── Claims Management ─────────────────────────────────────

    public function claims(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:submitted,under_review,approved,rejected,paid'],
        ]);

        $query = Claim::with([
                          'enrollee:id,enrollee_id,first_name,last_name',
                          'hospital:id,name,lga',
                      ])
                      ->orderByDesc('created_at');

        if ($status = $request->status) {
            $query->where('status', $status);
        }

        return $this->paginated($query->paginate(20), 'claims');
    }

    public function showClaim(string $id): JsonResponse
    {
        $claim = Claim::with(['enrollee', 'hospital', 'reviewer:id,name'])->findOrFail($id);
        return $this->success($claim);
    }

    public function updateClaim(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:submitted,under_review,approved,rejected,paid'],
            'notes'  => ['nullable', 'string', 'max:1000'],
        ]);

        $claim = Claim::findOrFail($id);
        $claim->update([
            'status'      => $validated['status'],
            'admin_notes' => $validated['notes'] ?? $claim->admin_notes,
            'reviewed_by' => auth('api')->id(),
            'reviewed_at' => now(),
            'paid_at'     => $validated['status'] === 'paid' ? now() : $claim->paid_at,
        ]);

        AuditLog::record(
            auth('api')->id(), 'admin',
            'CLAIM_STATUS_UPDATED', 'claim',
            $id,
            ['new_status' => $validated['status']]
        );

        return $this->success($claim, 'Claim status updated.');
    }

    // ── Hospitals ─────────────────────────────────────────────

    public function addHospital(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'min:3'],
            'lga'      => ['required', 'string'],
            'address'  => ['required', 'string'],
            'phone'    => ['required', 'string'],
            'email'    => ['nullable', 'email'],
            'type'     => ['required', 'array'],
            'services' => ['required', 'array'],
            'hours'    => ['required', 'string'],
            'lat'      => ['nullable', 'numeric'],
            'lng'      => ['nullable', 'numeric'],
        ]);

        $count    = Hospital::count() + 1;
        $code     = sprintf('KGS-H-%03d', $count);

        $hospital = Hospital::create([
            ...$validated,
            'code'          => $code,
            'is_accredited' => true,
            'accredited_at' => now(),
        ]);

        AuditLog::record(auth('api')->id(), 'admin', 'HOSPITAL_ADDED', 'hospital', $hospital->id);

        return $this->created($hospital, 'Hospital accredited and added.');
    }

    public function updateHospital(Request $request, string $id): JsonResponse
    {
        $hospital  = Hospital::findOrFail($id);
        $validated = $request->validate([
            'name'          => ['sometimes', 'string'],
            'address'       => ['sometimes', 'string'],
            'phone'         => ['sometimes', 'string'],
            'hours'         => ['sometimes', 'string'],
            'is_accredited' => ['sometimes', 'boolean'],
            'services'      => ['sometimes', 'array'],
        ]);

        $hospital->update($validated);
        return $this->success($hospital, 'Hospital updated.');
    }

    // ── Reports ───────────────────────────────────────────────

    public function enrollmentReport(Request $request): JsonResponse
    {
        $byMonth = Enrollee::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, count(*) as count, type")
                           ->where('created_at', '>=', now()->subMonths(12))
                           ->groupBy('month', 'type')
                           ->orderBy('month')
                           ->get();

        $byLga = Enrollee::selectRaw('lga, count(*) as count')
                         ->groupBy('lga')
                         ->orderByDesc('count')
                         ->get();

        return $this->success(compact('byMonth', 'byLga'));
    }

    public function claimsReport(Request $request): JsonResponse
    {
        $byStatus = Claim::selectRaw('status, count(*) as count, sum(amount) as total_amount')
                         ->groupBy('status')
                         ->get();

        $topHospitals = Claim::selectRaw('hospital_id, count(*) as claim_count, sum(amount) as total_amount')
                             ->with('hospital:id,name,lga')
                             ->groupBy('hospital_id')
                             ->orderByDesc('claim_count')
                             ->take(10)
                             ->get();

        return $this->success(compact('byStatus', 'topHospitals'));
    }

    public function revenueReport(Request $request): JsonResponse
    {
        $monthly = Transaction::selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, sum(amount) as total, count(*) as transactions")
                              ->where('status', 'success')
                              ->where('created_at', '>=', now()->subMonths(12))
                              ->groupBy('month')
                              ->orderBy('month')
                              ->get()
                              ->map(fn($r) => [
                                  'month'        => $r->month,
                                  'total_ngn'    => round($r->total / 100, 2),
                                  'transactions' => $r->transactions,
                              ]);

        return $this->success(['monthly' => $monthly]);
    }

    // ── Audit Log ─────────────────────────────────────────────

    public function auditLog(Request $request): JsonResponse
    {
        $logs = AuditLog::orderByDesc('created_at')->paginate(50);
        return $this->paginated($logs, 'logs');
    }
}
