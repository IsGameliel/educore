{{-- resources/views/admin/course_registrations/edit.blade.php --}}
@extends('layouts.dash')

@section('content')
<style>
    .course-reg-page .page-title-text {
        color: #001f54;
        font-weight: 700;
    }

    .course-reg-page .helper-text {
        color: #6b7280;
        font-size: 0.875rem;
    }

    .course-reg-page .card {
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 12px;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
    }

    .course-reg-page .student-chip {
        background: #f3f4f6;
        border-radius: 999px;
        color: #374151;
        display: inline-flex;
        font-size: 0.82rem;
        font-weight: 600;
        padding: 0.4rem 0.75rem;
    }

    .course-reg-page .table thead th {
        background: #001f54;
        color: #fff;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        vertical-align: middle;
        white-space: nowrap;
    }

    .course-reg-page .table tbody td {
        color: #1f2937;
        vertical-align: middle;
    }

    .course-reg-page .course-code {
        color: #111827;
        font-weight: 700;
        white-space: nowrap;
    }

    .course-reg-page .semester-link {
        border: 1px solid #d1d5db;
        color: #374151;
        font-weight: 600;
    }

    .course-reg-page .semester-link:hover {
        background: #f9fafb;
        color: #111827;
    }

    .course-reg-page .semester-link.active {
        background: #001f54;
        border-color: #001f54;
        color: #fff;
    }

    .course-reg-page .status-select {
        color: #111827;
        min-width: 9rem;
    }

    .course-reg-page .tip-text {
        color: #6b7280;
        font-size: 0.75rem;
        margin-top: 0.35rem;
    }
</style>

<div class="main-panel">
    <div class="content-wrapper course-reg-page">
        <div class="page-header">
            <div>
                <h3 class="page-title d-flex align-items-center mb-1">
                    <span class="page-title-icon bg-gradient-primary text-white me-2">
                        <i class="mdi mdi-pencil-box-outline"></i>
                    </span>
                    <span class="page-title-text">Edit Registration</span>
                </h3>
                <p class="helper-text mb-0">{{ $student->name }} - {{ $semester }} Semester - {{ $session }}</p>
            </div>

            <a href="{{ route('admin.course-registrations.show', $student->id) }}?semester={{ $semester }}&session={{ urlencode($session) }}" class="btn btn-outline-secondary btn-sm">
                <i class="mdi mdi-arrow-left me-1"></i> Back
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <div class="fw-semibold mb-2">Please fix these:</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-column flex-xl-row align-items-xl-start justify-content-between gap-4 mb-4">
                    <div>
                        <div class="helper-text text-uppercase fw-bold mb-1">Student</div>
                        <h4 class="mb-1">{{ $student->name }}</h4>
                        <div class="helper-text mb-3">{{ $student->email }}</div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="student-chip">Dept: {{ optional($student->department)->name ?? 'N/A' }}</span>
                            <span class="student-chip">Level: {{ $student->level ?? 'N/A' }}</span>
                            <span class="student-chip">Matric: {{ $student->matric_number ?? 'N/A' }}</span>
                            <span class="student-chip">Session: {{ $session }}</span>
                        </div>
                    </div>

                    <div class="d-flex flex-column align-items-xl-end gap-2">
                        <form method="GET" action="{{ route('admin.course-registrations.edit', $student->id) }}" class="d-flex flex-column flex-sm-row gap-2">
                            <input type="hidden" name="semester" value="{{ $semester }}">
                            <select name="session" class="form-control form-control-sm">
                                @foreach($academicSessions as $academicSession)
                                    <option value="{{ $academicSession }}" {{ $session === $academicSession ? 'selected' : '' }}>
                                        {{ $academicSession }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-secondary">Load Session</button>
                        </form>

                        <div class="d-flex flex-wrap gap-2">
                        <a
                            href="{{ route('admin.course-registrations.edit', $student->id) }}?semester=First&session={{ urlencode($session) }}"
                            class="btn btn-sm semester-link {{ $semester === 'First' ? 'active' : '' }}"
                        >
                            First Semester
                        </a>
                        <a
                            href="{{ route('admin.course-registrations.edit', $student->id) }}?semester=Second&session={{ urlencode($session) }}"
                            class="btn btn-sm semester-link {{ $semester === 'Second' ? 'active' : '' }}"
                        >
                            Second Semester
                        </a>
                    </div>
                    </div>
                </div>

                <div class="p-3 border-bottom">
                    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                    <p>Current profile: {{ $student->level }} Level. Level for {{ $session }}: {{ $sessionLevel ?? 'Not set' }}.</p>
                    <form method="POST" action="{{ route('admin.course-registrations.session-level', $student->id) }}" class="d-flex flex-wrap align-items-center gap-2">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="session" value="{{ $session }}">
                        <input type="hidden" name="semester" value="{{ $semester }}">
                        <label for="session-level">Student level for this session</label>
                        <select name="level" id="session-level" class="form-select w-auto" required>
                            <option value="">Select level</option>
                            @foreach(['100','200','300','400','500','600'] as $level)
                                <option value="{{ $level }}" @selected((string) old('level', $sessionLevel) === $level)>{{ $level }} Level</option>
                            @endforeach
                        </select>
                        <button class="btn btn-outline-primary" type="submit">Save session level</button>
                    </form>
                    <small class="text-muted">Save the historical level, then select courses below. This does not change the current profile level.</small>
                </div>

                <div class="p-3 border-bottom bg-light">
                    <h5 class="mb-1">Carryover courses</h5>
                    <p class="helper-text">Outstanding courses from previous levels available to register in {{ $semester }} Semester, {{ $session }}.</p>
                    @if($carryoverCourses->isEmpty())
                        <div class="text-muted">No outstanding carryover courses are available for this student.</div>
                    @else
                        <form method="POST" action="{{ route('admin.course-registrations.carryovers.store', $student->id) }}">
                            @csrf
                            <input type="hidden" name="session" value="{{ $session }}">
                            <input type="hidden" name="semester" value="{{ $semester }}">
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-3">
                                    <thead><tr><th>Select</th><th>Course</th><th>Title</th><th>Level</th><th>Failed in</th><th>Units</th></tr></thead>
                                    <tbody>
                                        @foreach($carryoverCourses as $course)
                                            <tr>
                                                <td><input class="form-check-input" type="checkbox" name="course_ids[]" value="{{ $course->id }}"></td>
                                                <td class="course-code">{{ $course->code }}</td>
                                                <td>{{ $course->title }}</td>
                                                <td>{{ $course->level }} Level</td>
                                                <td>{{ $course->failedResult->session }}</td>
                                                <td>{{ $course->credit_unit }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <button class="btn btn-outline-primary" type="submit"><i class="mdi mdi-plus me-1"></i> Register selected as carryover</button>
                        </form>
                    @endif
                </div>

                <div class="p-3 border-bottom">
                    <h5 class="mb-1">Add courses from the previous level</h5>
                    <p class="helper-text">Choose a previous level, department, and course offering session. Matching courses will be registered into the active session ({{ $activeSessionName }}). The Added marker applies when the course is already registered in that session. A course must have an earlier published failed result to be linked to a failed result.</p>
                    <form method="GET" action="{{ route('admin.course-registrations.edit', $student->id) }}" class="row g-2 align-items-end mb-3">
                        <input type="hidden" name="session" value="{{ $session }}">
                        <input type="hidden" name="semester" value="{{ $semester }}">
                        <div class="col-sm-6 col-lg-3">
                            <label class="form-label" for="previous-level">Level</label>
                            <select id="previous-level" name="previous_level" class="form-select" required>
                                <option value="">Select level</option>
                                @foreach(['100','200','300','400','500','600'] as $optionLevel)
                                    @if(!$activeSessionLevel || (int) $optionLevel < (int) $activeSessionLevel)
                                        <option value="{{ $optionLevel }}" @selected((string) $previousLevel === $optionLevel)>{{ $optionLevel }} Level</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <label class="form-label" for="previous-department">Department</label>
                            <select id="previous-department" name="previous_department_id" class="form-select" required>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" @selected((string) $previousDepartmentId === (string) $department->id)>{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <label class="form-label" for="previous-session">Course offering session</label>
                            <select id="previous-session" name="previous_session" class="form-select" required>
                                @foreach($academicSessions as $academicSession)
                                    <option value="{{ $academicSession }}" @selected($previousSession === $academicSession)>{{ $academicSession }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-3"><button class="btn btn-primary" type="submit">Show courses</button></div>
                    </form>
                    @if($previousLevel && $previousDepartmentId && $previousSession)
                        @if($previousLevelCourses->isEmpty())
                        <div class="text-muted">No courses match those level, department, session, and semester choices.</div>
                        @else
                        <form method="POST" action="{{ route('admin.course-registrations.previous-level-courses.store', $student->id) }}">
                            @csrf
                            <input type="hidden" name="session" value="{{ $previousSession }}">
                            <input type="hidden" name="registration_session" value="{{ $activeSessionName }}">
                            <input type="hidden" name="semester" value="{{ $semester }}">
                            <input type="hidden" name="department_id" value="{{ $previousDepartmentId }}">
                            <input type="hidden" name="level" value="{{ $previousLevel }}">
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-3">
                                    <thead><tr><th>Select</th><th>Course</th><th>Title</th><th>Level</th><th>Units</th></tr></thead>
                                    <tbody>
                                        @foreach($previousLevelCourses as $course)
                                            <tr>
                                                <td>
                                                    @if(in_array($course->id, $previousRegisteredCourseIds))
                                                        <span class="text-muted small">Added</span>
                                                    @else
                                                        <input class="form-check-input" type="checkbox" name="course_ids[]" value="{{ $course->id }}">
                                                    @endif
                                                </td>
                                                <td class="course-code">{{ $course->code }}</td>
                                                <td>{{ $course->title }}</td>
                                                <td>{{ $course->level }} Level</td>
                                                <td>{{ $course->credit_unit }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <button class="btn btn-outline-secondary" type="submit"><i class="mdi mdi-plus me-1"></i> Add selected previous-level courses</button>
                        </form>
                        @endif
                    @endif
                </div>

                <form method="POST" action="{{ route('admin.course-registrations.update', $student->id) }}">
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="semester" value="{{ $semester }}">
                    <input type="hidden" name="session" value="{{ $session }}">

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Select</th>
                                    <th>Code</th>
                                    <th>Title</th>
                                    <th>Credit Unit</th>
                                    <th>Prerequisites</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($courses as $course)
                                    @php
                                        $checked = in_array($course->id, $registeredCourseIds);
                                        $prereqTitles = $course->prerequisites->pluck('title')->toArray();
                                        $currentStatus = $registeredStatuses[$course->id] ?? 'registered';
                                    @endphp

                                    <tr>
                                        <td>
                                            <input
                                                type="checkbox"
                                                name="course_ids[]"
                                                value="{{ $course->id }}"
                                                {{ $checked ? 'checked' : '' }}
                                                class="form-check-input"
                                            >
                                        </td>

                                        <td class="course-code">{{ $course->code }}</td>
                                        <td>{{ $course->title }}</td>
                                        <td>{{ $course->credit_unit }}</td>

                                        <td>
                                            @if(count($prereqTitles))
                                                <ul class="mb-0 ps-3">
                                                    @foreach($prereqTitles as $title)
                                                        <li>{{ $title }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span class="text-muted">None</span>
                                            @endif
                                        </td>

                                        <td>
                                            <select name="statuses[{{ $course->id }}]" class="form-select form-select-sm status-select">
                                                <option value="registered" {{ $currentStatus === 'registered' ? 'selected' : '' }}>Registered</option>
                                                <option value="pending" {{ $currentStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                                                <option value="approved" {{ $currentStatus === 'approved' ? 'selected' : '' }}>Approved</option>
                                                <option value="rejected" {{ $currentStatus === 'rejected' ? 'selected' : '' }}>Rejected</option>
                                                <option value="withdrawn" {{ $currentStatus === 'withdrawn' ? 'selected' : '' }}>Withdrawn</option>
                                            </select>

                                            <div class="tip-text">Only applies if course is selected.</div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            No courses available for this student's department, level, and semester.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-end gap-2">
                        <a href="{{ route('admin.course-registrations.show', $student->id) }}?semester={{ $semester }}&session={{ urlencode($session) }}"
                           class="btn btn-outline-secondary">
                            Cancel
                        </a>

                        <button type="submit" class="btn btn-success">
                            <i class="mdi mdi-content-save me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
