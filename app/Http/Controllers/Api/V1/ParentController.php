<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domains\Students\Models\Student;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParentController extends Controller
{
    public function children(Request $request): JsonResponse
    {
        $user = $request->user();

        $parentRow = DB::table('parents')->where('user_id', $user->id)->first();

        if ($parentRow === null) {
            return response()->json(['data' => []]);
        }

        $studentIds = DB::table('student_parent_links')
            ->where('parent_id', $parentRow->id)
            ->pluck('student_id');

        $students = Student::query()
            ->whereIn('id', $studentIds)
            ->with(['class', 'section'])
            ->get()
            ->map(fn (Student $student): array => [
                'id' => $student->ulid,
                'admission_no' => $student->admission_no,
                'name' => $student->full_name,
                'class' => $student->class?->name,
                'section' => $student->section?->name,
                'photo' => $student->photo_path,
            ]);

        return response()->json(['data' => $students]);
    }
}
