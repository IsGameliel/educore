<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\CourseImport;
use DataTables; // yajra
use App\Exports\CoursesExport;
use App\Exports\CourseCatalogExport;
use App\Models\{
    AcademicSession, Department, Courses
};
use App\Support\ActivityLogger;


class CourseController extends Controller
{
    /**
     * Display a listing of the courses.
     */
    public function index(Request $request)
    {
        $departments = Department::orderBy('name')->get(['id','name']);
        $academicSessions = AcademicSession::orderByDesc('start_year')->get(['id', 'name']);

        $departmentId = $request->input('department_id', $request->input('department'));

        $query = Courses::with(['department', 'academicSession'])->latest('id');

        if ($request->filled('code')) {
            $query->where('code', 'like', "%{$request->code}%");
        }

        if ($request->filled('title')) {
            $query->where('title', 'like', "%{$request->title}%");
        }

        if (filled($departmentId)) {
            $query->where('department_id', $departmentId);
        }

        if ($request->filled('academic_session_id')) {
            $query->where('academic_session_id', $request->academic_session_id);
        }

        $courses = $query->paginate(15)->withQueryString();

        return view('admin.courses.index', compact('courses', 'departments', 'academicSessions'));
    }




    /**
     * Show the form for creating a new course.
     */
    public function create()
    {
        // Pass departments for dropdown selection in form
        $departments = Department::all();
        $academicSessions = AcademicSession::orderByDesc('start_year')->get();
        $defaultAcademicSessionId = old('academic_session_id', AcademicSession::current()?->id);

        return view('admin.courses.create', compact('departments', 'academicSessions', 'defaultAcademicSessionId'));
    }

    /**
     * Store a newly created course in storage.
     */
    public function store(Request $request)
    {
        // Validate input data
        $validated = $request->validate([
            'code' => 'required|string|max:15',
            'title' => 'required|string|max:255',
            'credit_unit' => 'required|integer|min:1|max:10',
            'course_status' => 'sometimes|required|in:Elective,Required,Compulsory',
            'semester' => 'required|string|in:First,Second',
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => 'exists:departments,id',
            'level' => 'required|int|max:535',
            'academic_session_id' => 'required|exists:academic_sessions,id',
        ]);

        $createdCourses = collect();

        DB::transaction(function () use ($validated, &$createdCourses) {
            foreach (array_unique($validated['department_ids']) as $departmentId) {
                $course = Courses::firstOrCreate(
                    [
                        'code' => $validated['code'],
                        'semester' => $validated['semester'],
                        'level' => $validated['level'],
                        'department_id' => $departmentId,
                        'academic_session_id' => $validated['academic_session_id'],
                    ],
                    [
                        'title' => $validated['title'],
                        'credit_unit' => $validated['credit_unit'],
                        'course_status' => $validated['course_status'] ?? 'Elective',
                    ]
                );

                if ($course->wasRecentlyCreated) {
                    $createdCourses->push($course);
                }
            }
        });

        $createdCount = $createdCourses->count();

        if ($createdCount === 0) {
            return redirect()->route('admin.courses.index')->with('warning', 'Matching course records already exist for the selected department(s).');
        }

        $createdCourses->each(function (Courses $course) {
            ActivityLogger::log(
                Auth::user(),
                'course_created',
                "Added {$course->code} - {$course->title} ({$course->credit_unit} unit(s)) for {$course->level} Level",
                [
                    'subject' => $course,
                    'department_id' => $course->department_id,
                    'properties' => [
                        'course_id' => $course->id,
                        'course_code' => $course->code,
                        'course_title' => $course->title,
                        'credit_unit' => $course->credit_unit,
                        'semester' => $course->semester,
                        'level' => (string) $course->level,
                        'academic_session_id' => $course->academic_session_id,
                        'academic_session' => $course->academicSession?->name,
                    ],
                ]
            );
        });

        $departmentTotal = count(array_unique($validated['department_ids']));
        $message = $createdCount === 1
            ? 'Course created successfully for 1 department.'
            : "Course created successfully for {$createdCount} departments.";

        if ($createdCount < $departmentTotal) {
            $message .= ' Existing matching course records were skipped.';
        }

        return redirect()->route('admin.courses.index')->with('success', $message);
    }

    /**
     * Show the form for editing the specified course.
     */
    public function edit(Courses $course)
    {
        $departments = Department::all();
        $academicSessions = AcademicSession::orderByDesc('start_year')->get();
        $selectedDepartmentIds = Courses::query()
            ->where('code', $course->code)
            ->where('title', $course->title)
            ->where('credit_unit', $course->credit_unit)
            ->where('semester', $course->semester)
            ->where('level', $course->level)
            ->where('academic_session_id', $course->academic_session_id)
            ->pluck('department_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($selectedDepartmentIds) && $course->department_id) {
            $selectedDepartmentIds = [$course->department_id];
        }

        return view('admin.courses.edit', compact('course', 'departments', 'academicSessions', 'selectedDepartmentIds'));
    }

    /**
     * Update the specified course in storage.
     */
    public function update(Request $request, Courses $course)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:15',
            'title' => 'required|string|max:255',
            'credit_unit' => 'required|integer|min:1|max:10',
            'course_status' => 'sometimes|required|in:Elective,Required,Compulsory',
            'semester' => 'required|string|in:First,Second',
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => 'exists:departments,id',
            'level' => 'required|int|max:535',
            'academic_session_id' => 'required|exists:academic_sessions,id',
        ]);

        $selectedDepartmentIds = array_values(array_unique($validated['department_ids']));
        $updatedCourses = collect();
        $createdCourses = collect();

        $originalSignature = [
            'code' => $course->code,
            'title' => $course->title,
            'credit_unit' => $course->credit_unit,
            'semester' => $course->semester,
            'level' => $course->level,
            'academic_session_id' => $course->academic_session_id,
        ];

        DB::transaction(function () use ($course, $validated, $selectedDepartmentIds, $originalSignature, &$updatedCourses, &$createdCourses) {
            $existingCourses = Courses::query()
                ->where($originalSignature)
                ->get()
                ->keyBy('department_id');

            foreach ($selectedDepartmentIds as $index => $departmentId) {
                $targetCourse = $existingCourses->get($departmentId);

                if (! $targetCourse && $departmentId === $course->department_id) {
                    $targetCourse = $course;
                }

                $payload = [
                    'code' => $validated['code'],
                    'title' => $validated['title'],
                    'credit_unit' => $validated['credit_unit'],
                    'course_status' => $validated['course_status'] ?? $course->course_status,
                    'semester' => $validated['semester'],
                    'department_id' => $departmentId,
                    'level' => $validated['level'],
                    'academic_session_id' => $validated['academic_session_id'],
                ];

                if ($targetCourse) {
                    $originalValues = $targetCourse->only(['code', 'title', 'credit_unit', 'semester', 'department_id', 'level', 'academic_session_id']);
                    $targetCourse->update($payload);
                    $updatedCourses->push([
                        'course' => $targetCourse->fresh(),
                        'original' => $originalValues,
                    ]);
                    continue;
                }

                $createdCourses->push(Courses::create($payload));
            }
        });

        $updatedCount = $updatedCourses->count();
        $createdCount = $createdCourses->count();

        $updatedCourses->each(function (array $entry) {
            /** @var Courses $course */
            $course = $entry['course'];
            $original = $entry['original'];
            $unitChanged = (int) ($original['credit_unit'] ?? 0) !== (int) $course->credit_unit;
            $description = $unitChanged
                ? "Updated {$course->code} - {$course->title} course unit from {$original['credit_unit']} to {$course->credit_unit}"
                : "Updated {$course->code} - {$course->title}";

            ActivityLogger::log(
                Auth::user(),
                'course_updated',
                $description,
                [
                    'subject' => $course,
                    'department_id' => $course->department_id,
                    'properties' => [
                        'course_id' => $course->id,
                        'course_code' => $course->code,
                        'course_title' => $course->title,
                        'credit_unit' => $course->credit_unit,
                        'old_credit_unit' => $original['credit_unit'] ?? null,
                        'semester' => $course->semester,
                        'level' => (string) $course->level,
                        'academic_session_id' => $course->academic_session_id,
                        'academic_session' => $course->academicSession?->name,
                    ],
                ]
            );
        });

        $createdCourses->each(function (Courses $course) {
            ActivityLogger::log(
                Auth::user(),
                'course_created',
                "Added {$course->code} - {$course->title} ({$course->credit_unit} unit(s)) for {$course->level} Level",
                [
                    'subject' => $course,
                    'department_id' => $course->department_id,
                    'properties' => [
                        'course_id' => $course->id,
                        'course_code' => $course->code,
                        'course_title' => $course->title,
                        'credit_unit' => $course->credit_unit,
                        'semester' => $course->semester,
                        'level' => (string) $course->level,
                        'academic_session_id' => $course->academic_session_id,
                        'academic_session' => $course->academicSession?->name,
                    ],
                ]
            );
        });

        $message = 'Course updated successfully.';

        if ($createdCount > 0) {
            $message .= " Added to {$createdCount} additional department(s).";
        }

        $message .= ' Departments not selected were left unchanged.';

        $filters = array_intersect_key($request->query(), array_flip(['title', 'department_id', 'department', 'academic_session_id', 'page']));

        return redirect()->to(route('admin.courses.index', $filters).'#course-'.$course->id)->with('success', $message);
    }

    public function updateStatus(Request $request, Courses $course)
    {
        $validated = $request->validate([
            'course_status' => ['required', 'string', 'in:'.implode(',', Courses::STATUSES)],
        ]);

        $previousStatus = $course->course_status;
        $course->update(['course_status' => $validated['course_status']]);

        if ($previousStatus !== $course->course_status) {
            ActivityLogger::log($request->user(), 'course_updated',
                "Changed {$course->code} - {$course->title} status from {$previousStatus} to {$course->course_status}.", [
                    'subject' => $course,
                    'department_id' => $course->department_id,
                    'properties' => [
                        'course_id' => $course->id,
                        'course_code' => $course->code,
                        'course_title' => $course->title,
                        'old_course_status' => $previousStatus,
                        'course_status' => $course->course_status,
                    ],
                ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['course_status' => $course->course_status]);
        }

        return back()->with('success', 'Course status updated successfully.');
    }

    public function updateCode(Request $request, Courses $course)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:15'],
        ]);

        $previousCode = $course->code;
        $course->update(['code' => trim($validated['code'])]);

        if ($previousCode !== $course->code) {
            ActivityLogger::log($request->user(), 'course_updated',
                "Changed {$course->title} course code from {$previousCode} to {$course->code}.", [
                    'subject' => $course,
                    'department_id' => $course->department_id,
                    'properties' => [
                        'course_id' => $course->id,
                        'old_course_code' => $previousCode,
                        'course_code' => $course->code,
                        'course_title' => $course->title,
                    ],
                ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['code' => $course->code]);
        }

        return back()->with('success', 'Course code updated successfully.');
    }

    /**
     * Remove the specified course from storage.
     */
    public function destroy(Courses $course)
    {
        if ($course->courseRegistrations()->exists()) {
            return back()->with('warning', "{$course->code} was kept because student registrations or result history refer to it.");
        }

        $course->delete();

        return redirect()->route('admin.courses.index')->with('success', 'Course deleted successfully!');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'selection_mode' => 'required|in:selected,all_matching',
            'course_ids' => 'required_if:selection_mode,selected|array|min:1',
            'course_ids.*' => 'required|integer|distinct|exists:courses,id',
            'title' => 'nullable|string|max:255',
            'department_id' => 'nullable|exists:departments,id',
            'academic_session_id' => 'nullable|exists:academic_sessions,id',
        ]);
        [$count, $protectedCodes, $protectedCount] = DB::transaction(function () use ($data, $request) {
            $query = Courses::query();
            if ($data['selection_mode'] === 'selected') {
                $query->whereIn('id', $data['course_ids']);
            } else {
                $query->when(filled($data['title'] ?? null), fn ($q) => $q->where('title', 'like', '%'.trim($data['title']).'%'))
                    ->when(filled($data['department_id'] ?? null), fn ($q) => $q->where('department_id', $data['department_id']))
                    ->when(filled($data['academic_session_id'] ?? null), fn ($q) => $q->where('academic_session_id', $data['academic_session_id']));
            }
            $courses = $query->orderBy('id')->lockForUpdate()->get();
            $protectedIds = \App\Models\CourseRegistration::whereIn('course_id', $courses->pluck('id'))
                ->distinct()->pluck('course_id')->map(fn ($id) => (int) $id)->all();
            $protected = $courses->whereIn('id', $protectedIds);
            $deletable = $courses->whereNotIn('id', $protectedIds);
            foreach ($deletable as $course) {
                ActivityLogger::log($request->user(), 'course_deleted', 'Deleted selected course.', [
                    'subject' => $course, 'department_id' => $course->department_id,
                    'properties' => ['before' => $course->toArray()],
                ]);
                $course->delete();
            }
            return [$deletable->count(), $protected->pluck('code')->unique()->take(10)->values()->all(), $protected->count()];
        });
        $redirect = back();
        if ($count > 0) {
            $redirect->with('success', "{$count} course(s) deleted successfully.");
        }
        if ($protectedCount > 0) {
            $samples = implode(', ', $protectedCodes);
            $more = $protectedCount > count($protectedCodes) ? ' and '.($protectedCount - count($protectedCodes)).' more' : '';
            $redirect->with('warning', "Kept {$protectedCount} course(s) because student registrations or result history refer to them. Examples: {$samples}{$more}.");
        }
        if ($count === 0 && $protectedCount === 0) {
            $redirect->with('warning', 'No matching courses were found to delete. Refresh the course list and try again.');
        }
        return $redirect;
    }

    public function assignPrerequisites(Request $request, Courses $course)
    {
        // Validate the input
        $request->validate([
            'prerequisites' => 'required|array',
            'prerequisites.*' => 'exists:courses,id',
        ]);

        // Attach prerequisites
        $course->prerequisites()->sync($request->prerequisites);

        return redirect()->back()->with('success', 'Prerequisites updated successfully!');
    }

    public function showPrerequisites(Courses $course)
    {
        // Fetch prerequisites and all courses
        $prerequisites = $course->prerequisites;
        $allCourses = Courses::all();

        return view('admin.courses.prerequisites', compact('course', 'prerequisites', 'allCourses'));
    }

    public function showImportForm()
    {
        return view('admin.courses.import');
    }

    public function export(Request $request)
    {
        $filters = $request->boolean('filtered');
        $export = new CourseCatalogExport(
            $filters ? $request->input('title') : null,
            $filters ? $request->input('department_id', $request->input('department')) : null,
            $filters ? $request->input('academic_session_id') : null,
        );

        return Excel::download($export, $filters ? 'filtered_courses.xlsx' : 'courses.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv',
        ]);

        $import = new CourseImport(Auth::user());

        Excel::import($import, $request->file('file'));

        $message = "{$import->createdCount()} course record(s) imported successfully.";

        if ($import->skippedCount() > 0) {
            $message .= " {$import->skippedCount()} existing course record(s) were updated or skipped.";
        }

        if ($import->failedRows()) {
            $redirectRoute = match ($request->input('return_to')) {
                'dashboard' => 'dashboard',
                'courses' => 'admin.courses.index',
                default => 'admin.courses.import.form',
            };

            return redirect()
                ->route($redirectRoute)
                ->with('warning', $message)
                ->with('import_errors', $import->failedRows());
        }

        $redirectRoute = $request->input('return_to') === 'dashboard'
            ? 'dashboard'
            : 'admin.courses.index';

        return redirect()->route($redirectRoute)->with('success', $message);
    }

}
