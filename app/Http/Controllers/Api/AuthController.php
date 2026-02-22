<?php

namespace App\Http\Controllers\Api;

use App\Models\Enrollee;
use App\Models\Admin;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class AuthController extends BaseApiController
{
    // ── Member login (phone + NIN) ────────────────────────────

    public function memberLogin(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => ['required', 'string', 'regex:/^0[789][01]\d{8}$/'],
            'nin'   => ['required', 'string', 'size:11', 'regex:/^\d+$/'],
        ]);

        $enrollee = Enrollee::where('phone', $request->phone)
                            ->where('nin', $request->nin)
                            ->with('plan')
                            ->first();

        if (!$enrollee) {
            return $this->error('Invalid credentials. Check your phone number and NIN.', 401);
        }

        if ($enrollee->status === 'pending_payment') {
            return $this->error('Your enrollment is not yet active. Please complete your payment first.', 403);
        }

        if ($enrollee->status === 'suspended') {
            return $this->error('Your enrollment has been suspended. Please contact KGSHIA support.', 403);
        }

        if ($enrollee->status === 'expired' || $enrollee->isExpired()) {
            return $this->error('Your enrollment has expired. Please renew to continue.', 403);
        }

        try {
            // Use the enrollee guard (set in config/auth.php)
            $token = JWTAuth::fromUser($enrollee);
        } catch (JWTException $e) {
            return $this->error('Could not create token. Please try again.', 500);
        }

        AuditLog::record($enrollee->id, 'enrollee', 'LOGIN', 'session');

        return $this->success([
            'token'      => $token,
            'token_type' => 'bearer',
            'expires_in' => config('jwt.ttl') * 60,
            'member'     => [
                'id'          => $enrollee->id,
                'enrollee_id' => $enrollee->enrollee_id,
                'first_name'  => $enrollee->first_name,
                'last_name'   => $enrollee->last_name,
                'phone'       => $enrollee->phone,
                'type'        => $enrollee->type,
                'status'      => $enrollee->status,
                'plan_name'   => $enrollee->plan?->name,
            ],
        ], 'Login successful.');
    }

    // ── Admin login (email + password) ────────────────────────

    public function adminLogin(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $admin = Admin::where('email', strtolower($request->email))
                      ->where('is_active', true)
                      ->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return $this->error('Invalid credentials.', 401);
        }

        try {
            // Admin uses its own guard — set in config/auth.php
            config(['jwt.user' => Admin::class]);
            $token = JWTAuth::fromUser($admin);
        } catch (JWTException $e) {
            return $this->error('Could not create token.', 500);
        }

        $admin->update(['last_login_at' => now()]);
        AuditLog::record($admin->id, 'admin', 'ADMIN_LOGIN', 'session');

        return $this->success([
            'token'      => $token,
            'token_type' => 'bearer',
            'admin'      => [
                'id'   => $admin->id,
                'name' => $admin->name,
                'role' => $admin->role,
            ],
        ], 'Admin login successful.');
    }

    // ── Get current authenticated user ────────────────────────

    public function me(Request $request): JsonResponse
    {
        $user = auth('api')->user();
        if (!$user) return $this->unauthorized();
        return $this->success($user);
    }

    // ── Refresh JWT token ─────────────────────────────────────

    public function refresh(): JsonResponse
    {
        try {
            $token = JWTAuth::refresh(JWTAuth::getToken());
            return $this->success([
                'token'      => $token,
                'token_type' => 'bearer',
                'expires_in' => config('jwt.ttl') * 60,
            ]);
        } catch (JWTException $e) {
            return $this->error('Token cannot be refreshed. Please login again.', 401);
        }
    }

    // ── Logout ───────────────────────────────────────────────

    public function logout(): JsonResponse
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
        } catch (JWTException) {
            // Token already expired — fine
        }
        return $this->success(null, 'Logged out successfully.');
    }
}
