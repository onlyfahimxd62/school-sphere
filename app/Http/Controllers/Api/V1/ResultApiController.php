<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResultApiController extends Controller
{
    public function mine(Request $request, TenantContext $context): JsonResponse
    {
        $user = $request->user();
        $studentId = $request->query('student_id');

        $studentRow = $studentId
            ? DB::table('students')->where('ulid', $studentId)->where('tenant_id', $context->tenantId())->first()
            : DB::table('students')->where('user_id', $user->id)->first();

        if ($studentRow === null) {
            return response()->json(['data' => []]);
        }

        $rows = DB::table('marks as m')
            ->join('exam_subjects as es', 'es.id', '=', 'm.exam_subject_id')
            ->join('exams as e', 'e.id', '=', 'es.exam_id')
            ->join('subjects as s', 's.id', '=', 'es.subject_id')
            ->where('m.tenant_id', $context->tenantId())
            ->where('m.student_id', $studentRow->id)
            ->where('m.is_published', true)
            ->select([
                'e.name as exam',
                's.name as subject',
                'm.marks_obtained',
                'm.max_marks',
                'm.grade',
                'm.remark',
            ])
            ->orderByDesc('e.id')
            ->get();

        return response()->json(['data' => $rows]);
    }
}
