<?php

namespace App\Http\Controllers\Api;

use App\Models\Plan;
use Illuminate\Http\JsonResponse;

class PlanController extends BaseApiController
{
    public function index(): JsonResponse
    {
        $plans = Plan::active()->orderBy('price_annual')->get();
        return $this->success($plans);
    }

    public function show(string $slug): JsonResponse
    {
        $plan = Plan::where('slug', $slug)->active()->first();
        if (!$plan) return $this->notFound('Plan');
        return $this->success($plan);
    }
}
