<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceApiController extends Controller
{
    public function mine(Request $request, TenantContext $context): JsonResponse
    {
        $user = $request->user();
        $month = $request->query('month', Carbon::now()->format('Y-m'));
        [$year, $monthNum] = explode('-', $month);

        $studentId = $request->query('student_id');

        $studentRow = $studentId
            ? DB::table('students')->where('ulid', $studentId)->where('tenant_id', $context->tenantId())->first()
            : DB::table('students')->where('user_id', $user->id)->first();

        if ($studentRow === null) {
            return response()->json(['data' => []]);
        }

        $rows = DB::table('student_attendance')
            ->where('tenant_id', $context->tenantId())
            ->where('student_id', $studentRow->id)
            ->whereYear('date', $year)
            ->whereMonth('date', $monthNum)
            ->orderBy('date')
            ->get(['date', 'status', 'remark']);

        return response()->json(['data' => $rows]);
    }
}
