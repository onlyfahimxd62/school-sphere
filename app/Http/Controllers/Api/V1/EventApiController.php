<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventApiController extends Controller
{
    public function index(Request $request, TenantContext $context): JsonResponse
    {
        $rows = DB::table('events')
            ->where('tenant_id', $context->tenantId())
            ->where('starts_at', '>=', now()->subDay())
            ->orderBy('starts_at')
            ->limit(50)
            ->get(['ulid', 'title', 'description', 'starts_at', 'ends_at', 'location']);

        return response()->json(['data' => $rows]);
    }
}
