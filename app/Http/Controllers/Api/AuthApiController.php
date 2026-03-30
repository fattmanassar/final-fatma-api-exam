<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Schedule;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AuthApiController extends Controller
{
    public function loginAndGetSchedule(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $loginResponse = Http::post('https://quiztoxml.ucas.edu.ps/api/login', [
            'username' => $request->username,
            'password' => $request->password,
        ]);

        $loginData = $loginResponse->json();

        if (isset($loginData['success']) && $loginData['success'] == false) {
            return response()->json([
                'message' => $loginData['message']
            ], 401);
        }

        $data = $loginData['data'] ?? [];

        $studentNumber = $data['user_id'] ?? $data['student_id'] ?? $data['id'] ?? null;
        $studentName   = $data['name'] ?? $data['student_name'] ?? $data['full_name'] ?? $data['username'] ?? 'Unknown';
        $token         = $loginData['Token'] ?? null;

        if (!$studentNumber || !$token) {
            return response()->json([
                'message' => 'لم يتم الحصول على بيانات الطالب أو التوكن من API الأولى',
                'response' => $loginData
            ], 422);
        }

        $student = Student::updateOrCreate(
            [
                'student_number' => $studentNumber
            ],
            [
                'student_name' => $studentName,
                'token' => $token,
            ]
        );

        $tableResponse = Http::post('https://quiztoxml.ucas.edu.ps/api/get-table', [
            'user_id' => $studentNumber,
            'token' => $token,
        ]);

        $tableData = $tableResponse->json();

        if (!$tableResponse->successful()) {
            return response()->json([
                'message' => 'فشل في جلب الجدول الدراسي',
                'response' => $tableData
            ], 422);
        }

        $rows = $tableData['data'] ?? $tableData;

        if (!is_array($rows)) {
            return response()->json([
                'message' => 'صيغة بيانات الجدول غير صحيحة',
                'response' => $tableData
            ], 422);
        }

        Schedule::where('student_id', $student->id)->delete();

        foreach ($rows as $row) {
            $courseName = $row['course_name'] ?? $row['name'] ?? 'Unknown Course';
            $courseCode = $row['course_code'] ?? $row['code'] ?? null;

            $course = Course::firstOrCreate(
                [
                    'course_name' => $courseName
                ],
                [
                    'course_code' => $courseCode
                ]
            );

            Schedule::create([
                'student_id'    => $student->id,
                'course_id'     => $course->id,
                'day'           => $row['day'] ?? null,
                'from_time'     => $row['from_time'] ?? $row['from'] ?? null,
                'to_time'       => $row['to_time'] ?? $row['to'] ?? null,
                'room'          => $row['room'] ?? $row['classroom'] ?? null,
                'teacher_name'  => $row['teacher_name'] ?? $row['teacher'] ?? null,
                'section'       => $row['section'] ?? null,
                'semester'      => $row['semester'] ?? 'الفصل الأول',
                'academic_year' => $row['academic_year'] ?? '2025/2026',
            ]);
        }

        return response()->json([
            'message' => 'تم تسجيل الدخول وجلب الجدول الدراسي بنجاح',
            'student' => $student,
            'schedule_count' => Schedule::where('student_id', $student->id)->count(),
        ]);
    }

    public function showStudentSchedule($studentId)
{
    $student = Student::with('schedules.course')->find($studentId);

    if (!$student) {
        return response()->json([
            'message' => 'الطالب غير موجود'
        ], 404);
    }

    return response()->json([
        'student_number' => $student->student_number,
        'student_name' => $student->student_name,
        'schedules' => $student->schedules
    ]);
}
}