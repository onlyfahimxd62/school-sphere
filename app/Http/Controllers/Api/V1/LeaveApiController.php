<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveApiController extends Controller
{
    public function store(Request $request, TenantContext $context): JsonResponse
    {
        $data = $request->validate([
            'leave_type_id' => ['required', 'string'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:512'],
        ]);

        $user = $request->user();
        $employeeRow = DB::table('employees')->where('user_id', $user->id)->first();

        if ($employeeRow === null) {
            abort(403, 'Only staff members can request leave from this endpoint.');
        }

        $leaveTypeRow = DB::table('leave_types')
            ->where('tenant_id', $context->tenantId())
            ->where('ulid', $data['leave_type_id'])
            ->first();

        if ($leaveTypeRow === null) {
            abort(422, 'Unknown leave type.');
        }

        $id = DB::table('leave_applications')->insertGetId([
            'tenant_id' => $context->tenantId(),
            'employee_id' => $employeeRow->id,
            'leave_type_id' => $leaveTypeRow->id,
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'days' => max(1, (strtotime($data['ends_on']) - strtotime($data['starts_on'])) / 86400 + 1),
            'reason' => $data['reason'],
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $id, 'status' => 'pending'], 201);
    }
}
