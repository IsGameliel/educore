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

                    <!-- Table container for horizontal scrolling -->
                    <div style="overflow-x: auto; margin-top: 20px;">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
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
                                    <tr><td colspan="5" class="text-center">{{ $archived ? 'No archived staff accounts.' : 'No active staff accounts.' }}</td></tr>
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
