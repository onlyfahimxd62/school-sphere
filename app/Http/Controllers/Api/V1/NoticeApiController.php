<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NoticeApiController extends Controller
{
    public function index(Request $request, TenantContext $context): JsonResponse
    {
        $rows = DB::table('notices')
            ->where('tenant_id', $context->tenantId())
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->limit(50)
            ->get(['ulid', 'title', 'body', 'priority', 'published_at']);

        return response()->json(['data' => $rows]);
    }
}
