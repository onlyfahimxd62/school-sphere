<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoutineApiController extends Controller
{
    public function mine(Request $request, TenantContext $context): JsonResponse
    {
        $user = $request->user();

        $studentRow = DB::table('students')->where('user_id', $user->id)->first();

        if ($studentRow === null) {
            return response()->json(['data' => []]);
        }

        $rows = DB::table('routine_entries as re')
            ->join('routines as r', 'r.id', '=', 're.routine_id')
            ->join('time_slots as ts', 'ts.id', '=', 're.time_slot_id')
            ->leftJoin('subjects as s', 's.id', '=', 're.subject_id')
            ->leftJoin('users as t', 't.id', '=', 're.teacher_user_id')
            ->where('re.tenant_id', $context->tenantId())
            ->where('r.section_id', $studentRow->section_id)
            ->where('r.is_published', true)
            ->select([
                're.day_of_week',
                'ts.starts_at',
                'ts.ends_at',
                's.name as subject',
                't.name as teacher',
                're.room',
            ])
            ->orderBy('re.day_of_week')
            ->orderBy('ts.starts_at')
            ->get();

        return response()->json(['data' => $rows]);
    }
}
