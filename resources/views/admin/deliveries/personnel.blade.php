@extends('layouts.admin')

@section('title', 'Delivery Riders')

@php
    $activeRiders = $personnel->where('is_active', true);
    $activeAssignments = $personnel->sum('active_assignments');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <div class="breadcrumb-admin">
                <a href="{{ route('admin.dashboard') }}">Admin</a> <i class="bi bi-chevron-right"></i>
                <a href="{{ route('admin.deliveries.index') }}">Deliveries</a> <i class="bi bi-chevron-right"></i>
                <span>Delivery Riders</span>
            </div>
            <h1>Delivery riders</h1>
            <p>Add riders, keep their contact details current and control who can be assigned to orders.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline-admin">
                <i class="bi bi-arrow-left me-1"></i> Delivery board
            </a>
        </div>
    </div>

    <div class="stat-grid three">
        <div class="stat-card">
            <span class="stat-icon"><i class="bi bi-person-badge"></i></span>
            <div class="stat-body">
                <span class="stat-label">Total Riders</span>
                <span class="stat-value">{{ number_format($personnel->count()) }}</span>
                <span class="stat-note">All delivery personnel records</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon green"><i class="bi bi-check2-circle"></i></span>
            <div class="stat-body">
                <span class="stat-label">Active Riders</span>
                <span class="stat-value">{{ number_format($activeRiders->count()) }}</span>
                <span class="stat-note">Available for assignment</span>
            </div>
        </div>
        <div class="stat-card">
            <span class="stat-icon aqua"><i class="bi bi-truck"></i></span>
            <div class="stat-body">
                <span class="stat-label">Active Assignments</span>
                <span class="stat-value">{{ number_format($activeAssignments) }}</span>
                <span class="stat-note">Confirmed or out-for-delivery orders</span>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-4">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-person-plus"></i> Add a rider</h2>
                        <p class="panel-subtitle">Riders can be assigned to deliveries immediately.</p>
                    </div>
                </div>
                <div class="panel-body">
                    <form method="POST" action="{{ route('admin.deliveries.personnel.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label for="name" class="form-label">Full name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="name" name="name" value="{{ old('name') }}" minlength="3" maxlength="120" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-2">
                            <label for="phone" class="form-label">Mobile number</label>
                            <input type="tel" class="form-control @error('phone') is-invalid @enderror"
                                   id="phone" name="phone" value="{{ old('phone') }}"
                                   maxlength="20" inputmode="tel" placeholder="03xx xxxxxxx" required>
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-2">
                            <label for="area" class="form-label">Preferred area <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" class="form-control @error('area') is-invalid @enderror"
                                   id="area" name="area" value="{{ old('area') }}" maxlength="120"
                                   placeholder="e.g. Kohi Goth">
                            @error('area')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea class="form-control @error('notes') is-invalid @enderror"
                                      id="notes" name="notes" rows="2" maxlength="500"
                                      placeholder="Availability or vehicle details">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-check mb-3">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" checked>
                            <label class="form-check-label" for="is_active">Rider is active</label>
                        </div>
                        <button type="submit" class="btn btn-admin w-100">
                            <i class="bi bi-plus-lg me-1"></i> Add rider
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2 class="panel-title"><i class="bi bi-people"></i> Rider directory</h2>
                        <p class="panel-subtitle">{{ $personnel->count() }} {{ \Illuminate\Support\Str::plural('rider', $personnel->count()) }} on record.</p>
                    </div>
                    <span class="badge badge-soft-success">{{ $activeRiders->count() }} active</span>
                </div>

                @if($personnel->isEmpty())
                    <div class="empty-admin">
                        <i class="bi bi-person-badge"></i>
                        <h3>No riders yet</h3>
                        <p>Add your first delivery rider using the form.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-admin align-middle">
                            <thead>
                                <tr>
                                    <th>Rider</th>
                                    <th>Area</th>
                                    <th>Assignments</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($personnel as $rider)
                                    @php
                                        $initials = \Illuminate\Support\Str::of($rider->name)->explode(' ')->filter()->map(fn ($word) => \Illuminate\Support\Str::substr($word, 0, 1))->take(2)->implode('');
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="customer-cell">
                                                <span class="avatar-circle">{{ $initials ?: 'DR' }}</span>
                                                <div>
                                                    <span class="cell-main">{{ $rider->name }}</span>
                                                    <span class="cell-sub">{{ $rider->phone }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="cell-muted">{{ $rider->area ?: 'All areas' }}</td>
                                        <td>
                                            <span class="cell-main">{{ number_format($rider->active_assignments) }}</span>
                                            <span class="cell-sub">active now</span>
                                        </td>
                                        <td>
                                            @if($rider->is_active)
                                                <span class="badge badge-soft-success">Active</span>
                                            @else
                                                <span class="badge badge-soft-danger">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <button type="button" class="btn btn-sm btn-outline-admin"
                                                        data-rider-edit-toggle="#rider-edit-{{ $rider->id }}"
                                                        aria-expanded="false" aria-controls="rider-edit-{{ $rider->id }}">
                                                    <i class="bi bi-pencil"></i> Edit
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr class="d-none" id="rider-edit-{{ $rider->id }}">
                                        <td colspan="5" style="background:#fbfeff;">
                                            <form method="POST" action="{{ route('admin.deliveries.personnel.update', $rider) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="row g-2 align-items-end">
                                                    <div class="col-md-4">
                                                        <label class="form-label" for="rider-name-{{ $rider->id }}">Name</label>
                                                        <input type="text" class="form-control form-control-sm" id="rider-name-{{ $rider->id }}"
                                                               name="name" value="{{ $rider->name }}" minlength="3" maxlength="120" required>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label" for="rider-phone-{{ $rider->id }}">Mobile</label>
                                                        <input type="tel" class="form-control form-control-sm" id="rider-phone-{{ $rider->id }}"
                                                               name="phone" value="{{ $rider->phone }}" maxlength="20" required>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <label class="form-label" for="rider-area-{{ $rider->id }}">Area</label>
                                                        <input type="text" class="form-control form-control-sm" id="rider-area-{{ $rider->id }}"
                                                               name="area" value="{{ $rider->area }}" maxlength="120">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <div class="form-check">
                                                            <input type="hidden" name="is_active" value="0">
                                                            <input class="form-check-input" type="checkbox" name="is_active"
                                                                   id="rider-active-{{ $rider->id }}" value="1" @checked($rider->is_active)>
                                                            <label class="form-check-label" for="rider-active-{{ $rider->id }}">Active</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-8">
                                                        <label class="form-label" for="rider-notes-{{ $rider->id }}">Notes</label>
                                                        <input type="text" class="form-control form-control-sm" id="rider-notes-{{ $rider->id }}"
                                                               name="notes" value="{{ $rider->notes }}" maxlength="500">
                                                    </div>
                                                    <div class="col-md-4 d-flex gap-2">
                                                        <button type="submit" class="btn btn-sm btn-admin flex-grow-1">
                                                            <i class="bi bi-check2 me-1"></i> Save
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-soft"
                                                                data-rider-edit-toggle="#rider-edit-{{ $rider->id }}">
                                                            Cancel
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="panel-foot">
                    <div class="info-note">
                        <i class="bi bi-info-circle"></i>
                        <div>
                            Inactive riders remain in history but cannot be selected for new deliveries.
                            Deleting riders is intentionally not available so past delivery records stay intact.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
