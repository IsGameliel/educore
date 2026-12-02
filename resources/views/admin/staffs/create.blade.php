@extends('layouts.dash')

@section('content')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="page-header">
            <h3 class="page-title">
                <span class="page-title-icon bg-gradient-primary text-white me-2">
                    <i class="mdi mdi-home"></i>
                </span> Add Staff
            </h3>
        </div>

        <!-- Registration Form -->
        <div class="card">
            <div class="card-body">
                <form action="{{ route('admin.staffs.store') }}" method="POST">
                    @csrf

                        <!-- Full Name -->
                            <div class="form-group">
                                <label for="name">Full Name</label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
                                @error('name')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>

                        <!-- Email -->
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
                                @error('email')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>

                        <!-- usertype -->
                            <div class="form-group">
                                <label for="usertype">Position</label>
                                <select name="usertype" id="usertype" class="form-control" required>
                                    <option value="">Choose usertype</option>
                                    <option value="guest" {{ old('usertype') == 'guest' ? 'selected' : '' }}>Guest</option>
                                    <option value="lecturer" {{ old('usertype') == 'lecturer' ? 'selected' : '' }}>Lecturer</option>
                                    <option value="exam_officer" {{ old('usertype') == 'exam_officer' ? 'selected' : '' }}>Exam Officer</option>
                                    <option value="vc" {{ old('usertype') == 'vc' ? 'selected' : '' }}>Vice Chancellor</option>
                                    <option value="registrar" {{ old('usertype') == 'registrar' ? 'selected' : '' }}>Registrar</option>
                                    <option value="burser" {{ old('usertype') == 'burser' ? 'selected' : '' }}>Burser</option>
                                    <option value="admin" {{ old('usertype') == 'admin' ? 'selected' : '' }}>Admin</option>
                                </select>
                                @error('usertype')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-group" id="course-assignment-group" style="{{ old('usertype') === 'lecturer' ? '' : 'display: none;' }}">
                                <label for="course-search">Assigned Courses</label>
                                <input type="search" id="course-search" class="form-control mb-2" placeholder="Search by course code or title" autocomplete="off">
                                <div class="course-options border rounded p-2" style="max-height: 260px; overflow-y: auto;">
                                    @foreach ($courses as $course)
                                        <label class="course-option d-flex align-items-center gap-2 py-1" data-search="{{ strtolower($course->code.' '.$course->title.' '.($course->department->name ?? '')) }}">
                                            <input type="checkbox" name="course_ids[]" value="{{ $course->id }}" {{ in_array($course->id, old('course_ids', [])) ? 'checked' : '' }}>
                                            <span>{{ $course->code }} - {{ $course->title }} ({{ $course->department->name ?? 'N/A' }})</span>
                                        </label>
                                    @endforeach
                                    <p class="course-no-results text-muted small mb-0 d-none">No matching courses.</p>
                                </div>
                                <small class="text-muted">Search by course code or title, then select one or more courses.</small>
                                @error('course_ids')
                                    <span class="text-danger d-block">{{ $message }}</span>
                                @enderror
                                @error('course_ids.*')
                                    <span class="text-danger d-block">{{ $message }}</span>
                                @enderror
                            </div>

                        <!-- Password -->
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" name="password" id="password" class="form-control" required>
                                @error('password')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>

                        <!-- Confirm Password -->
                            <div class="form-group">
                                <label for="password_confirmation">Confirm Password</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                                @error('password_confirmation')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>
                    <button type="submit" class="btn btn-success">Add Staff</button>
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
        const staffTypeSelect = document.getElementById('usertype');
        const courseAssignmentGroup = document.getElementById('course-assignment-group');

        if (!staffTypeSelect || !courseAssignmentGroup) {
            return;
        }

        function toggleCourseAssignment() {
            courseAssignmentGroup.style.display = staffTypeSelect.value === 'lecturer' ? 'block' : 'none';
        }

        staffTypeSelect.addEventListener('change', toggleCourseAssignment);
        toggleCourseAssignment();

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
