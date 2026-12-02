@extends('layouts.dash')

<style>
    /* Style the entire pagination container */
    .pagination-container {
        text-align: center;
        margin-top: 20px;
    }

    /* Style the pagination links (Next, Previous) */
    .pagination .page-item {
        margin: 0 5px;
    }

    /* Customize the active page link */
    .pagination .page-item.active .page-link {
        background-color: #007bff;
        border-color: #007bff;
        color: white;
        font-weight: bold;
    }

    /* Style the "Next" and "Previous" buttons */
    .pagination .page-link {
        background-color: #f8f9fa;
        border: 1px solid #ddd;
        color: #007bff;
        padding: 10px 15px;
        border-radius: 4px;
        font-size: 16px;
        transition: background-color 0.3s ease;
    }

    /* Hover effect for the page links */
    .pagination .page-link:hover {
        background-color: #e2e6ea;
        color: #0056b3;
    }

    /* Disabled page links (e.g., when there's no next or previous page) */
    .pagination .page-item.disabled .page-link {
        background-color: #f8f9fa;
        color: #ccc;
        pointer-events: none;
    }

    /* Customize "Next" and "Previous" buttons */
    .pagination .page-item:first-child .page-link {
        border-top-left-radius: 20px;
        border-bottom-left-radius: 20px;
        width: 5% !important;
    }

    .pagination .page-item:last-child .page-link {
        border-top-right-radius: 20px;
        border-bottom-right-radius: 20px;
    }

    .pagination-container img, svg{
        width: 5% !important;
    }

</style>

@section('content')

    <div class="main-panel">
        <div class="content-wrapper">
            <div class="page-header">
                <h3 class="page-title">
                    <span class="page-title-icon bg-gradient-primary text-white me-2">
                        <i class="mdi mdi-home"></i>
                    </span> Staffs
                </h3>
                <nav aria-label="breadcrumb">
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item active" aria-current="page">
                            <span></span>All Staffs <i class="mdi mdi-alert-circle-outline icon-sm text-primary align-middle"></i>
                        </li>
                    </ul>
                </nav>
            </div>

            <!-- Registration Form -->
            <div class="card">
                <div class="card-body">
                    @if(session('success'))<div class="alert alert-success mt-3" role="status">{{ session('success') }}</div>@endif
                    @if(session('error'))<div class="alert alert-danger mt-3" role="alert">{{ session('error') }}</div>@endif
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.staffs.index') }}" class="btn {{ !$archived ? 'btn-primary' : 'btn-outline-primary' }}">Active Staff</a>
                        <a href="{{ route('admin.staffs.index', ['archived' => 1]) }}" class="btn {{ $archived ? 'btn-primary' : 'btn-outline-primary' }}">Archived Staff</a>
                        @unless($archived)<a href="{{ route('admin.staffs.create') }}" class="btn btn-success">Add New Staff</a>@endunless
                    </div>

                    <form id="bulk-staff-action" action="{{ route('admin.staffs.bulk-delete') }}" method="POST" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="archived" value="{{ $archived ? 1 : 0 }}">
                        <button id="bulk-staff-submit" type="submit" class="btn btn-danger" disabled>{{ $archived ? 'Delete permanently selected' : 'Deactivate selected' }}</button>
                        <span id="bulk-staff-count" class="text-muted ms-2">0 selected</span>
                    </form>

                    <!-- Table container for horizontal scrolling -->
                    <div style="overflow-x: auto; margin-top: 20px;">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" id="select-all-staff" aria-label="Select all staff on this page"></th>
                                    <th>Name</th>
                                    <th>Usertype</th>
                                    <th>Email</th>
                                    <th>Assigned Courses</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($staffs as $staff)
                                    <tr>
                                        <td><input type="checkbox" class="staff-selection" name="staff_ids[]" value="{{ $staff->id }}" form="bulk-staff-action" aria-label="Select {{ $staff->name }}"></td>
                                        <td>{{ $staff->name }}</td>
                                        <td>{{ $staff->usertype }}</td>
                                        <td>{{ $staff->email }}</td>
                                        <td>
                                            @if ($staff->usertype === 'lecturer' && $staff->assignedCourses->isNotEmpty())
                                                {{ $staff->assignedCourses->pluck('code')->implode(', ') }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            @if($archived)
                                                <form action="{{ route('admin.staffs.restore', $staff->id) }}" method="POST" class="d-inline">@csrf<button type="submit" class="btn btn-outline-success">Restore</button></form>
                                                <form action="{{ route('admin.staffs.permanent-delete', $staff->id) }}" method="POST" class="d-inline">@csrf @method('DELETE')<button type="submit" class="btn btn-danger" onclick="return confirm('Permanently delete {{ addslashes($staff->name) }}? This cannot be undone, and accounts referenced by institutional records will be kept.')">Delete permanently</button></form>
                                            @else
                                                <a href="{{ route('admin.staffs.edit', $staff->id) }}" class="btn btn-warning">Edit</a>
                                                <form action="{{ route('admin.staffs.destroy', $staff->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Deactivate this staff account? Institutional records will be retained.')">Deactivate</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center">{{ $archived ? 'No archived staff accounts.' : 'No active staff accounts.' }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination-container">
                        {{ $staffs->links() }}
                    </div>
                </div>
            </div>

        </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const checkboxes = Array.from(document.querySelectorAll('.staff-selection'));
    const selectAll = document.getElementById('select-all-staff');
    const submit = document.getElementById('bulk-staff-submit');
    const countLabel = document.getElementById('bulk-staff-count');
    const form = document.getElementById('bulk-staff-action');
    const archived = form.querySelector('input[name="archived"]').value === '1';
    const update = () => {
        const count = checkboxes.filter(box => box.checked).length;
        submit.disabled = count === 0;
        countLabel.textContent = `${count} selected`;
        selectAll.checked = count > 0 && count === checkboxes.length;
        selectAll.indeterminate = count > 0 && count < checkboxes.length;
    };
    selectAll.addEventListener('change', () => {
        checkboxes.forEach(box => { box.checked = selectAll.checked; });
        update();
    });
    checkboxes.forEach(box => box.addEventListener('change', update));
    form.addEventListener('submit', event => {
        const count = checkboxes.filter(box => box.checked).length;
        const action = archived ? 'permanently delete' : 'deactivate';
        if (!count || !window.confirm(`Are you sure you want to ${action} ${count} selected staff account(s)?${archived ? ' This cannot be undone.' : ' Their institutional records will be retained.'}`)) {
            event.preventDefault();
        }
    });
});
</script>
@endsection
