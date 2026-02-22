<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\HospitalController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\ClaimController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\UssdController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\VerifyController;

/*
|--------------------------------------------------------------------------
| KGSHIA API Routes
|--------------------------------------------------------------------------
|
| All routes are prefixed with /api (set in bootstrap/app.php)
| Authentication uses JWT via tymon/jwt-auth
|
*/

// ── Health check ─────────────────────────────────────────────
Route::get('/health', function () {
    return response()->json([
        'success'     => true,
        'service'     => 'KGSHIA API',
        'version'     => '2.0.0',
        'environment' => app()->environment(),
        'timestamp'   => now()->toISOString(),
        'db'          => DB::connection()->getPdo() ? 'connected' : 'disconnected',
    ]);
});

// ── Public routes ─────────────────────────────────────────────

// Plans
Route::prefix('plans')->group(function () {
    Route::get('/',      [PlanController::class, 'index']);
    Route::get('/{slug}',[PlanController::class, 'show']);
});

// Hospitals (public directory — REC-07)
Route::prefix('hospitals')->group(function () {
    Route::get('/',          [HospitalController::class, 'index']);
    Route::get('/lgas',      [HospitalController::class, 'lgas']);
    Route::get('/{id}',      [HospitalController::class, 'show']);
});

// Enrollment (REC-08)
Route::prefix('enrollment')->group(function () {
    Route::get('/check',     [EnrollmentController::class, 'checkEligibility']);
    Route::post('/',         [EnrollmentController::class, 'store']);
});

// Payment (REC-08)
Route::prefix('payment')->group(function () {
    Route::post('/verify',   [PaymentController::class, 'verify']);
    Route::post('/webhook',  [PaymentController::class, 'webhook']); // Paystack webhook
});

// USSD — Africa's Talking (*889#) (REC-15)
Route::post('/ussd',         [UssdController::class, 'handle']);

// Public member verification (for hospitals to scan QR)
Route::get('/verify/{enrolleeId}', [VerifyController::class, 'verify']);

// Contact form
Route::post('/contact',      [ContactController::class, 'store']);

// ── Member authentication ─────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/login',    [AuthController::class, 'memberLogin']);
    Route::post('/refresh',  [AuthController::class, 'refresh'])->middleware('auth:api');
    Route::delete('/logout', [AuthController::class, 'logout'])->middleware('auth:api');
    Route::get('/me',        [AuthController::class, 'me'])->middleware('auth:api');
});

// ── Member portal (protected) ─────────────────────────────────
Route::middleware(['auth:api'])->prefix('member')->group(function () {
    Route::get('/profile',          [MemberController::class, 'profile']);
    Route::patch('/profile',        [MemberController::class, 'updateProfile']);
    Route::get('/id-card',          [MemberController::class, 'idCard']);
    Route::get('/id-card/pdf',      [MemberController::class, 'idCardPdf']);
    Route::get('/beneficiaries',    [MemberController::class, 'beneficiaries']);
    Route::post('/beneficiaries',   [MemberController::class, 'addBeneficiary']);
    Route::delete('/beneficiaries/{id}', [MemberController::class, 'removeBeneficiary']);
});

// ── Claims (member) ───────────────────────────────────────────
Route::middleware(['auth:api'])->prefix('claims')->group(function () {
    Route::get('/',          [ClaimController::class, 'index']);
    Route::post('/',         [ClaimController::class, 'store']);
    Route::get('/{id}',      [ClaimController::class, 'show']);
});

// ── Admin authentication ──────────────────────────────────────
Route::prefix('admin/auth')->group(function () {
    Route::post('/login',    [AdminController::class, 'login']);
    Route::delete('/logout', [AdminController::class, 'logout'])->middleware('auth:api');
});

// ── Admin routes (protected) ──────────────────────────────────
Route::middleware(['auth:api'])->prefix('admin')->group(function () {

    // Dashboard stats
    Route::get('/stats',               [AdminController::class, 'stats']);

    // Enrollees
    Route::get('/enrollees',           [AdminController::class, 'enrollees']);
    Route::get('/enrollees/{id}',      [AdminController::class, 'showEnrollee']);
    Route::patch('/enrollees/{id}',    [AdminController::class, 'updateEnrollee']);

    // Claims management
    Route::get('/claims',              [AdminController::class, 'claims']);
    Route::get('/claims/{id}',         [AdminController::class, 'showClaim']);
    Route::patch('/claims/{id}',       [AdminController::class, 'updateClaim']);

    // Hospitals (admin can add/edit)
    Route::post('/hospitals',          [AdminController::class, 'addHospital']);
    Route::patch('/hospitals/{id}',    [AdminController::class, 'updateHospital']);

    // Reports
    Route::get('/reports/enrollment',  [AdminController::class, 'enrollmentReport']);
    Route::get('/reports/claims',      [AdminController::class, 'claimsReport']);
    Route::get('/reports/revenue',     [AdminController::class, 'revenueReport']);

    // Audit log
    Route::get('/audit-log',           [AdminController::class, 'auditLog']);
});
