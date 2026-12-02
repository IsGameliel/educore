@extends('layouts.dash')

@section('content')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="page-header">
            <h3 class="page-title">
                <span class="page-title-icon bg-gradient-primary text-white me-2">
                    <i class="mdi mdi-home"></i>
                </span> Update staff
            </h3>
        </div>

        <!-- Registration Form -->
        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.staffs.update', $staff->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $staff->name) }}" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $staff->email) }}" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password" class="form-control">
                        <small class="form-text text-muted">Leave blank to keep the current password.</small>
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label for="usertype" class="form-label">User Tyoe</label>
                        <select name="usertype" id="usertype" class="form-control" required>
                            <option value="bursar" {{ old('usertype', $staff->usertype) == 'bursar' ? 'selected' : '' }}>Bursar</option>
                            <option value="registrar" {{ old('usertype', $staff->usertype) == 'registrar' ? 'selected' : '' }}>Registrar</option>
                            <option value="vc" {{ old('usertype', $staff->usertype) == 'vc' ? 'selected' : '' }}>Vice Chancellor</option>
                            <option value="admin" {{ old('usertype', $staff->usertype) == 'admin' ? 'selected' : '' }}>Admin</option>
                            <option value="exam_officer" {{ old('usertype', $staff->usertype) == 'exam_officer' ? 'selected' : '' }}>Exam Officer</option>
                            <option value="lecturer" {{ old('usertype', $staff->usertype) == 'lecturer' ? 'selected' : '' }}>Lecturer</option>
                            <option value="guest" {{ old('usertype', $staff->usertype) == 'guest' ? 'selected' : '' }}>Guest</option>
                            <option value="student" {{ old('usertype', $staff->usertype) == 'student' ? 'selected' : '' }}>Student</option>
                        </select>
                    </div>

                    <div class="mb-3" id="course-assignment-group" style="{{ old('usertype', $staff->usertype) === 'lecturer' ? '' : 'display: none;' }}">
                        <label for="course-search" class="form-label">Assigned Courses</label>
                        @php
                            $selectedCourses = old('course_ids', $staff->assignedCourses->pluck('id')->all());
                        @endphp
                        <input type="search" id="course-search" class="form-control mb-2" placeholder="Search by course code or title" autocomplete="off">
                        <div class="course-options border rounded p-2" style="max-height: 260px; overflow-y: auto;">
                            @foreach ($courses as $course)
                                <label class="course-option d-flex align-items-center gap-2 py-1" data-search="{{ strtolower($course->code.' '.$course->title.' '.($course->department->name ?? '')) }}">
                                    <input type="checkbox" name="course_ids[]" value="{{ $course->id }}" {{ in_array($course->id, $selectedCourses) ? 'checked' : '' }}>
                                    <span>{{ $course->code }} - {{ $course->title }} ({{ $course->department->name ?? 'N/A' }})</span>
                                </label>
                            @endforeach
                            <p class="course-no-results text-muted small mb-0 d-none">No matching courses.</p>
                        </div>
                        <small class="form-text text-muted">Search by course code or title, then select one or more courses.</small>
                    </div>

                    <button type="submit" class="btn btn-primary">Update</button>
                </form>
            </div>
        </div>
    </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const editStaffTypeSelect = document.getElementById('usertype');
        const editCourseAssignmentGroup = document.getElementById('course-assignment-group');

        if (!editStaffTypeSelect || !editCourseAssignmentGroup) {
            return;
        }

        function toggleEditCourseAssignment() {
            editCourseAssignmentGroup.style.display = editStaffTypeSelect.value === 'lecturer' ? 'block' : 'none';
        }

        editStaffTypeSelect.addEventListener('change', toggleEditCourseAssignment);
        toggleEditCourseAssignment();

        const courseSearch = document.getElementById('course-search');
        const courseOptions = Array.from(document.querySelectorAll('.course-option'));
        const noResults = document.querySelector('.course-no-results');
        courseSearch.addEventListener('input', function () {
            const term = this.value.trim().toLocaleLowerCase();
            let visible = 0;
            courseOptions.forEach(option => {
                const matches = option.dataset.search.includes(term);
                option.classList.toggle('d-none', !matches);
                if (matches) visible++;
            });
            noResults.classList.toggle('d-none', visible > 0);
        });
    });
</script>
@endsection
