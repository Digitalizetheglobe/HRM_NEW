@extends('layouts.admin')

@section('page-title')
    {{ __('Work From Home') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('Work From Home') }}</li>
@endsection

@section('action-button')
    @if (($isEmployee && empty($wfhProbationBlocked)) || $canApprove)
        <button type="button"
                class="btn btn-sm btn-primary"
                id="wfhAddBtn"
                data-bs-toggle="modal"
                data-bs-target="#wfhModal"
                title="{{ $isEmployee ? __('Request WFH') : __('Assign WFH') }}"
                aria-label="{{ $isEmployee ? __('Request WFH') : __('Assign WFH') }}">
            <i class="ti ti-plus"></i>
        </button>
    @endif
@endsection

@push('css-page')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
    .hrm-wfh-wrap * { font-family: 'Inter', sans-serif; }

    .hrm-stat-card {
        background: #fff;
        border: 1px solid #e8edf5;
        border-radius: 16px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 10px rgba(0, 26, 59, 0.04);
    }
    .hrm-stat-label { font-size: 0.72rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.06em; }
    .hrm-stat-value { font-size: 1.5rem; font-weight: 800; color: #1e293b; margin-top: 2px; }
    .hrm-stat-icon { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }

    .hrm-tabs-nav { display: flex; gap: 8px; border-bottom: 2px solid #f1f5f9; margin-bottom: 20px; padding-bottom: 8px; flex-wrap: nowrap; overflow-x: auto; }
    .hrm-tab-btn { background: none; border: none; padding: 7px 14px; font-size: 0.82rem; font-weight: 700; color: #64748b; border-radius: 8px; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; white-space: nowrap; flex-shrink: 0; }
    .hrm-tab-btn.active { background: #eff6ff; color: #1e3a8a; }
    .hrm-tab-btn:hover:not(.active) { background: #f8fafc; color: #1e293b; }

    .hrm-main-card { background: #fff; border-radius: 16px; border: 1px solid #e8edf5; box-shadow: 0 2px 12px rgba(0, 26, 59, 0.05); overflow: hidden; }
    .hrm-card-hdr { padding: 16px 20px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 12px; background: #fafbfd; }
    .hrm-card-hdr h5 { font-size: 0.95rem; font-weight: 700; color: #1e293b; margin: 0; display: flex; align-items: center; gap: 8px; }

    .hrm-table { width: 100%; border-collapse: collapse; }
    .hrm-table th { background: #f8fafc; color: #6b7280; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; padding: 12px 18px; text-align: left; border-bottom: 1px solid #f1f5f9; white-space: nowrap; }
    .hrm-table td { padding: 14px 18px; border-bottom: 1px solid #f8fafc; font-size: 0.84rem; color: #374151; vertical-align: middle; }
    .hrm-table tr:last-child td { border-bottom: none; }
    .hrm-table tbody tr:hover td { background: #fafbfd; }

    .hrm-date-chip { display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; color: #1e293b; border-radius: 8px; padding: 4px 10px; font-size: 0.78rem; font-weight: 600; white-space: nowrap; }
    .hrm-badge { display: inline-flex; align-items: center; gap: 5px; border-radius: 20px; padding: 4px 11px; font-size: 0.72rem; font-weight: 700; white-space: nowrap; }
    .hrm-badge-approved { background: #d1fae5; color: #065f46; }
    .hrm-badge-pending  { background: #fef3c7; color: #92400e; }
    .hrm-badge-rejected { background: #fee2e2; color: #991b1b; }

    .wfh-mobile-card { padding: 14px 16px; border-bottom: 1px solid #f1f5f9; }
    .wfh-mobile-card:last-child { border-bottom: none; }

    .hrm-wfh-wrap .choices { margin-bottom: 0; }
    .hrm-wfh-wrap .choices__inner { min-height: 36px; padding: 3px 10px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: 0.84rem; }
    #wfhModal .choices__inner { min-height: 42px; padding: 6px 12px; }
    .hrm-wfh-wrap .choices__list--dropdown { z-index: 1070; border-radius: 10px; border-color: #e2e8f0; box-shadow: 0 10px 30px rgba(0,26,59,0.12); }
    .hrm-wfh-wrap .choices__list--dropdown .choices__item--selectable.is-highlighted { background: #eff6ff; color: #1e3a8a; }
    .hrm-bulk-del-btn { width: auto !important; height: auto !important; padding: 6px 14px !important; background: #dc3545; color: #fff; border: none; border-radius: 8px; font-size: 0.78rem; font-weight: 700; white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; transition: background 0.2s; }
    .hrm-bulk-del-btn:hover { background: #bb2d3b; color: #fff; }
</style>
@endpush

@section('content')
<div class="hrm-wfh-wrap">
    @if ($isEmployee && !empty($wfhProbationBlocked))
        <div class="alert alert-warning d-flex align-items-center gap-2 mb-3" style="border-radius:12px;">
            <i class="ti ti-info-circle fs-5"></i>
            <span>{{ __('Work From Home requests are not available during the first 3 months of joining.') }}</span>
        </div>
    @endif
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="hrm-stat-card">
                <div>
                    <div class="hrm-stat-label">{{ __('Total Requests') }}</div>
                    <div class="hrm-stat-value">{{ $counts['all'] }}</div>
                </div>
                <div class="hrm-stat-icon" style="background:#eef2ff;color:#1e3a8a;">
                    <i class="ti ti-home"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hrm-stat-card">
                <div>
                    <div class="hrm-stat-label">{{ __('Pending') }}</div>
                    <div class="hrm-stat-value" style="color:#d97706;">{{ $counts['pending'] }}</div>
                </div>
                <div class="hrm-stat-icon" style="background:#fef3c7;color:#d97706;">
                    <i class="ti ti-clock"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hrm-stat-card">
                <div>
                    <div class="hrm-stat-label">{{ __('Approved') }}</div>
                    <div class="hrm-stat-value" style="color:#059669;">{{ $counts['approved'] }}</div>
                </div>
                <div class="hrm-stat-icon" style="background:#d1fae5;color:#059669;">
                    <i class="ti ti-check"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hrm-stat-card">
                <div>
                    <div class="hrm-stat-label">{{ __('Rejected') }}</div>
                    <div class="hrm-stat-value" style="color:#dc2626;">{{ $counts['rejected'] }}</div>
                </div>
                <div class="hrm-stat-icon" style="background:#fee2e2;color:#dc2626;">
                    <i class="ti ti-x"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="hrm-main-card mb-3" style="padding:14px 18px; overflow:visible;">
        <form method="GET" action="{{ route('attendance.wfh.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            @if (!$isEmployee)
                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label fw-bold mb-1" style="font-size:0.7rem;">
                        <i class="ti ti-user"></i> {{ __('Employee') }}
                    </label>
                    <select name="employee_id" id="wfhFilterEmployeeSelect" class="form-select form-select-sm" style="border-radius:8px; border-color:#e2e8f0;">
                        <option value="">{{ __('All Employees') }}</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}" {{ (string)($employeeFilter ?? '') === (string)$emp->id ? 'selected' : '' }}>
                                {{ $emp->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-6 col-sm-4 col-md-3">
                <label class="form-label fw-bold mb-1" style="font-size:0.7rem;">
                    <i class="ti ti-calendar"></i> {{ __('From Date') }}
                </label>
                <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" class="form-control form-control-sm" style="border-radius:8px; border-color:#e2e8f0;">
            </div>
            <div class="col-6 col-sm-4 col-md-3">
                <label class="form-label fw-bold mb-1" style="font-size:0.7rem;">
                    <i class="ti ti-calendar"></i> {{ __('To Date') }}
                </label>
                <input type="date" name="to_date" value="{{ $toDate ?? '' }}" class="form-control form-control-sm" style="border-radius:8px; border-color:#e2e8f0;">
            </div>
            <div class="col-12 col-sm-4 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-fill" style="border-radius:8px;">
                    <i class="ti ti-search me-1"></i>{{ __('Filter') }}
                </button>
                <a href="{{ route('attendance.wfh.index', ['status' => $statusFilter]) }}" class="btn btn-sm btn-light" style="border-radius:8px;" title="{{ __('Reset') }}">
                    <i class="ti ti-refresh"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="hrm-tabs-nav">
        @foreach (['All', 'Pending', 'Approved', 'Rejected'] as $tab)
            <a href="{{ route('attendance.wfh.index', array_filter(['status' => $tab, 'employee_id' => $employeeFilter ?? null, 'from_date' => $fromDate ?? null, 'to_date' => $toDate ?? null])) }}"
               class="hrm-tab-btn {{ $statusFilter === $tab ? 'active' : '' }}">
                @if ($tab === 'All')
                    <i class="ti ti-list"></i>
                @elseif ($tab === 'Pending')
                    <i class="ti ti-clock"></i>
                @elseif ($tab === 'Approved')
                    <i class="ti ti-circle-check"></i>
                @else
                    <i class="ti ti-circle-x"></i>
                @endif
                {{ __($tab) }}
            </a>
        @endforeach
    </div>

    <div class="hrm-main-card">
        <div class="hrm-card-hdr flex-wrap">
            <h5>
                <i class="ti ti-home-check" style="color:#001a3b;"></i>
                {{ __('Work From Home Requests') }}
            </h5>
            <div class="d-flex align-items-center gap-2 ms-auto">
                @if ($canApprove)
                    <form id="wfhBulkDeleteForm" action="{{ route('attendance.wfh.bulk_delete') }}" method="POST" class="d-inline m-0">
                        @csrf
                        <div id="wfhBulkDeleteInputs"></div>
                        <button type="button" id="wfhBulkDeleteBtn" class="hrm-bulk-del-btn" style="display:none;">
                            <i class="ti ti-trash"></i>
                            <span>{{ __('Delete Selected') }} (<span id="wfhSelectedCount">0</span>)</span>
                        </button>
                    </form>
                @endif
                <span style="background:#f1f5f9; color:#475569; border-radius:8px; padding:4px 12px; font-size:0.78rem; font-weight:700;">
                    {{ $wfhRequests->count() }} {{ __('records') }}
                </span>
            </div>
        </div>

        {{-- Desktop Table --}}
        <div class="d-none d-md-block table-responsive" style="padding: 12px 16px;">
            <table class="table hrm-table" id="{{ $wfhRequests->isNotEmpty() ? 'pc-dt-simple' : '' }}">
                <thead>
                    <tr>
                        @if ($canApprove)
                            <th style="width:40px;">
                                <input type="checkbox" id="wfhSelectAll" class="form-check-input" style="cursor:pointer;" title="{{ __('Select All') }}">
                            </th>
                        @endif
                        @if (!$isEmployee)
                            <th>{{ __('Employee') }}</th>
                        @endif
                        <th>{{ __('Start Date') }}</th>
                        <th>{{ __('End Date') }}</th>
                        <th>{{ __('Reason') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actioned By') }}</th>
                        @if ($canApprove)
                            <th class="text-end">{{ __('Action') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($wfhRequests as $wfh)
                        <tr>
                            @if ($canApprove)
                                <td>
                                    <input type="checkbox" class="form-check-input wfh-row-checkbox" value="{{ $wfh->id }}" style="cursor:pointer;">
                                </td>
                            @endif
                            @if (!$isEmployee)
                                <td>
                                    <div class="fw-bold text-dark">{{ $wfh->employee->full_name ?? $wfh->employee->name ?? '-' }}</div>
                                </td>
                            @endif
                            <td>
                                <span class="hrm-date-chip">
                                    <i class="ti ti-calendar"></i>
                                    {{ \Carbon\Carbon::parse($wfh->start_date)->format('d M Y') }}
                                </span>
                            </td>
                            <td>
                                <span class="hrm-date-chip">
                                    <i class="ti ti-calendar"></i>
                                    {{ \Carbon\Carbon::parse($wfh->end_date)->format('d M Y') }}
                                </span>
                            </td>
                            <td style="max-width: 280px;">
                                <div class="text-dark small">{{ $wfh->reason }}</div>
                                @if ($wfh->status === 'Rejected' && !empty($wfh->rejection_reason))
                                    <div class="text-danger small mt-1">
                                        <strong>{{ __('Rejection Note:') }}</strong> {{ $wfh->rejection_reason }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($wfh->status === 'Pending')
                                    <span class="hrm-badge hrm-badge-pending"><i class="ti ti-clock"></i> {{ __('Pending') }}</span>
                                @elseif ($wfh->status === 'Approved')
                                    <span class="hrm-badge hrm-badge-approved"><i class="ti ti-circle-check"></i> {{ __('Approved') }}</span>
                                @else
                                    <span class="hrm-badge hrm-badge-rejected"><i class="ti ti-circle-x"></i> {{ __('Rejected') }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($wfh->actionUser)
                                    <div class="small fw-semibold text-dark">{{ $wfh->actionUser->name }}</div>
                                    <div class="text-muted" style="font-size:0.72rem;">{{ $wfh->action_at ? $wfh->action_at->format('d M Y, h:i A') : '' }}</div>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            @if ($canApprove)
                                <td class="text-center Action">
                                    <span>
                                        @if ($wfh->status === 'Pending' || $wfh->status === 'Approved')
                                            <div class="action-btn bg-success ms-2">
                                                <a href="#" class="mx-3 btn btn-sm align-items-center wfh-action-btn"
                                                   data-approve="{{ $wfh->status === 'Pending' ? route('attendance.wfh.approve', $wfh->id) : '' }}"
                                                   data-reject="{{ route('attendance.wfh.reject', $wfh->id) }}"
                                                   data-employee="{{ $wfh->employee->full_name ?? $wfh->employee->name ?? '-' }}"
                                                   data-applied="{{ $wfh->created_at ? \Auth::user()->dateFormat($wfh->created_at) : '-' }}"
                                                   data-start="{{ \Auth::user()->dateFormat($wfh->start_date) }}"
                                                   data-end="{{ \Auth::user()->dateFormat($wfh->end_date) }}"
                                                   data-reason="{{ $wfh->reason }}"
                                                   data-status="{{ $wfh->status }}"
                                                   data-bs-toggle="modal"
                                                   data-bs-target="#wfhActionModal"
                                                   data-bs-original-title="{{ __('Work From Home Action') }}"
                                                   title="{{ __('Work From Home Action') }}">
                                                    <i class="ti ti-caret-right text-white"></i>
                                                </a>
                                            </div>
                                        @endif
                                        <div class="action-btn bg-info ms-2">
                                            <a href="#" class="mx-3 btn btn-sm align-items-center wfh-edit-btn"
                                               data-employee-id="{{ $wfh->employee_id }}"
                                               data-start="{{ \Carbon\Carbon::parse($wfh->start_date)->format('Y-m-d') }}"
                                               data-end="{{ \Carbon\Carbon::parse($wfh->end_date)->format('Y-m-d') }}"
                                               data-reason="{{ $wfh->reason }}"
                                               data-update="{{ route('attendance.wfh.update', $wfh->id) }}"
                                               data-bs-toggle="modal"
                                               data-bs-target="#wfhModal"
                                               data-bs-original-title="{{ __('Edit') }}"
                                               title="{{ __('Edit') }}">
                                                <i class="ti ti-pencil text-white"></i>
                                            </a>
                                        </div>
                                        <div class="action-btn bg-danger ms-2">
                                            <form method="POST" action="{{ route('attendance.wfh.destroy', $wfh->id) }}" id="delete-wfh-{{ $wfh->id }}">
                                                @csrf
                                                @method('DELETE')
                                                <a href="#" class="mx-3 btn btn-sm align-items-center bs-pass-para" data-bs-original-title="{{ __('Delete') }}" title="{{ __('Delete') }}">
                                                    <i class="ti ti-trash text-white"></i>
                                                </a>
                                            </form>
                                        </div>
                                    </span>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canApprove ? 8 : ($isEmployee ? 5 : 6) }}" class="text-center py-5 text-muted">
                                <i class="ti ti-home-off fs-2 d-block mb-2"></i>
                                {{ __('No Work From Home requests found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="d-md-none">
            @forelse ($wfhRequests as $wfh)
                <div class="wfh-mobile-card">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            @if (!$isEmployee)
                                <div class="fw-bold text-dark" style="font-size:0.9rem;">{{ $wfh->employee->full_name ?? $wfh->employee->name ?? '-' }}</div>
                            @endif
                            <div class="mt-1 d-flex flex-wrap gap-1">
                                <span class="hrm-date-chip">
                                    <i class="ti ti-calendar"></i>
                                    {{ \Carbon\Carbon::parse($wfh->start_date)->format('d M Y') }}
                                    @if ($wfh->start_date !== $wfh->end_date)
                                        - {{ \Carbon\Carbon::parse($wfh->end_date)->format('d M Y') }}
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div>
                            @if ($wfh->status === 'Pending')
                                <span class="hrm-badge hrm-badge-pending"><i class="ti ti-clock"></i> {{ __('Pending') }}</span>
                            @elseif ($wfh->status === 'Approved')
                                <span class="hrm-badge hrm-badge-approved"><i class="ti ti-circle-check"></i> {{ __('Approved') }}</span>
                            @else
                                <span class="hrm-badge hrm-badge-rejected"><i class="ti ti-circle-x"></i> {{ __('Rejected') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="text-dark small mb-2" style="word-break:break-word;">
                        <span class="text-muted fw-semibold">{{ __('Reason:') }}</span> {{ $wfh->reason }}
                        @if ($wfh->status === 'Rejected' && !empty($wfh->rejection_reason))
                            <div class="text-danger small mt-1">
                                <strong>{{ __('Rejection Note:') }}</strong> {{ $wfh->rejection_reason }}
                            </div>
                        @endif
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2" style="border-top:1px dashed #e2e8f0;">
                        <div class="text-muted" style="font-size:0.74rem;">
                            @if ($wfh->actionUser)
                                {{ __('By') }} <strong class="text-dark">{{ $wfh->actionUser->name }}</strong>
                                · {{ $wfh->action_at ? $wfh->action_at->format('d M, h:i A') : '' }}
                            @else
                                {{ __('Awaiting action') }}
                            @endif
                        </div>
                        @if ($canApprove)
                            <span>
                                @if ($wfh->status === 'Pending' || $wfh->status === 'Approved')
                                    <div class="action-btn bg-success ms-2">
                                        <a href="#" class="mx-3 btn btn-sm align-items-center wfh-action-btn"
                                           data-approve="{{ $wfh->status === 'Pending' ? route('attendance.wfh.approve', $wfh->id) : '' }}"
                                           data-reject="{{ route('attendance.wfh.reject', $wfh->id) }}"
                                           data-employee="{{ $wfh->employee->full_name ?? $wfh->employee->name ?? '-' }}"
                                           data-applied="{{ $wfh->created_at ? \Auth::user()->dateFormat($wfh->created_at) : '-' }}"
                                           data-start="{{ \Auth::user()->dateFormat($wfh->start_date) }}"
                                           data-end="{{ \Auth::user()->dateFormat($wfh->end_date) }}"
                                           data-reason="{{ $wfh->reason }}"
                                           data-status="{{ $wfh->status }}"
                                           data-bs-toggle="modal"
                                           data-bs-target="#wfhActionModal"
                                           title="{{ __('Work From Home Action') }}">
                                            <i class="ti ti-caret-right text-white"></i>
                                        </a>
                                    </div>
                                @endif
                                <div class="action-btn bg-info ms-2">
                                    <a href="#" class="mx-3 btn btn-sm align-items-center wfh-edit-btn"
                                       data-employee-id="{{ $wfh->employee_id }}"
                                       data-start="{{ \Carbon\Carbon::parse($wfh->start_date)->format('Y-m-d') }}"
                                       data-end="{{ \Carbon\Carbon::parse($wfh->end_date)->format('Y-m-d') }}"
                                       data-reason="{{ $wfh->reason }}"
                                       data-update="{{ route('attendance.wfh.update', $wfh->id) }}"
                                       data-bs-toggle="modal"
                                       data-bs-target="#wfhModal"
                                       title="{{ __('Edit') }}">
                                        <i class="ti ti-pencil text-white"></i>
                                    </a>
                                </div>
                                <div class="action-btn bg-danger ms-2">
                                    <form method="POST" action="{{ route('attendance.wfh.destroy', $wfh->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <a href="#" class="mx-3 btn btn-sm align-items-center bs-pass-para" title="{{ __('Delete') }}">
                                            <i class="ti ti-trash text-white"></i>
                                        </a>
                                    </form>
                                </div>
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-5 text-muted">
                    <i class="ti ti-home-off fs-2 d-block mb-2"></i>
                    {{ __('No Work From Home requests found.') }}
                </div>
            @endforelse
        </div>
    </div>

    @if (($isEmployee && empty($wfhProbationBlocked)) || $canApprove)
        <!-- Request / Assign WFH Modal -->
        <div class="modal fade" id="wfhModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-home-plus"></i>
                            <span id="wfhModalTitleText">{{ $isEmployee ? __('Work From Home Request') : __('Assign Work From Home') }}</span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('attendance.wfh.store') }}" method="POST" id="wfhSubmitForm"
                          data-store-url="{{ route('attendance.wfh.store') }}"
                          data-store-title="{{ $isEmployee ? __('Work From Home Request') : __('Assign Work From Home') }}"
                          data-store-btn="{{ $isEmployee ? __('Submit Request') : __('Assign WFH') }}">
                        @csrf
                        <div class="modal-body">
                            @if ($canApprove)
                                <div class="mb-3">
                                    <label class="form-label fw-bold"><i class="ti ti-user"></i> {{ __('Employee') }} <span class="text-danger">*</span></label>
                                    <select name="employee_id" id="wfhModalEmployeeSelect" class="form-control">
                                        <option value="">{{ __('Select Employee') }}</option>
                                        <option value="all">{{ __('All Employees') }}</option>
                                        @foreach ($employees as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-bold"><i class="ti ti-calendar"></i> {{ __('Start Date') }} <span class="text-danger">*</span></label>
                                    <input type="date"
                                           name="start_date"
                                           id="wfhStartDate"
                                           class="form-control"
                                           style="cursor:pointer;"
                                           @if($isEmployee) min="{{ date('Y-m-d') }}" @endif
                                           value="{{ old('start_date', date('Y-m-d')) }}"
                                           onclick="this.showPicker && this.showPicker()"
                                           required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-bold"><i class="ti ti-calendar"></i> {{ __('End Date') }} <span class="text-danger">*</span></label>
                                    <input type="date"
                                           name="end_date"
                                           id="wfhEndDate"
                                           class="form-control"
                                           style="cursor:pointer;"
                                           @if($isEmployee) min="{{ date('Y-m-d') }}" @endif
                                           value="{{ old('end_date', date('Y-m-d')) }}"
                                           onclick="this.showPicker && this.showPicker()"
                                           required>
                                </div>
                            </div>

                            <div class="mb-1">
                                <label class="form-label fw-bold"><i class="ti ti-file-text"></i> {{ __('Reason') }} <span class="text-danger">*</span></label>
                                <textarea name="reason"
                                          class="form-control"
                                          placeholder="{{ __('Enter reason for Work From Home...') }}"
                                          required>{{ old('reason') }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <input type="button" value="{{ __('Cancel') }}" class="btn btn-light" data-bs-dismiss="modal">
                            <button type="submit" class="btn btn-primary" id="wfhSubmitBtn">
                                {{ $isEmployee ? __('Submit Request') : __('Assign WFH') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($canApprove)
        <div class="modal fade" id="wfhActionModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Work From Home Action') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-12">
                                <table class="table modal-table">
                                    <tr>
                                        <th>{{ __('Employee') }}</th>
                                        <td id="wfhActionEmp">-</td>
                                    </tr>
                                    <tr>
                                        <th>{{ __('Applied On') }}</th>
                                        <td id="wfhActionApplied">-</td>
                                    </tr>
                                    <tr>
                                        <th>{{ __('Start Date') }}</th>
                                        <td id="wfhActionStart">-</td>
                                    </tr>
                                    <tr>
                                        <th>{{ __('End Date') }}</th>
                                        <td id="wfhActionEnd">-</td>
                                    </tr>
                                    <tr>
                                        <th>{{ __('Reason') }}</th>
                                        <td id="wfhActionReason">-</td>
                                    </tr>
                                    <tr>
                                        <th>{{ __('Status') }}</th>
                                        <td id="wfhActionStatus">-</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <form id="approveWfhForm" method="POST">
                            @csrf
                            <input type="submit" value="{{ __('Approved') }}" class="btn btn-success rounded" id="wfhApproveSubmit">
                        </form>
                        <form id="rejectWfhForm" method="POST">
                            @csrf
                            <input type="submit" value="{{ __('Reject') }}" class="btn btn-danger rounded" id="wfhRejectSubmit">
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bulk Delete Confirmation Modal -->
        <div class="modal fade" id="bulkDeleteWfhModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="ti ti-trash"></i> {{ __('Delete WFH Entries') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2 text-dark" style="font-size:0.9rem;">
                            {{ __('Are you sure you want to delete') }}
                            <strong><span id="bulkDeleteWfhCount">0</span></strong>
                            {{ __('selected Work From Home entry/entries?') }}
                        </p>
                        <p class="mb-0 text-muted small">{{ __('This action cannot be undone.') }}</p>
                    </div>
                    <div class="modal-footer">
                        <input type="button" value="{{ __('Cancel') }}" class="btn btn-light" data-bs-dismiss="modal">
                        <button type="button" id="confirmBulkDeleteWfhBtn" class="btn btn-danger">{{ __('Yes, Delete') }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('script-page')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var wfhEmployeeChoices = null;
    if (typeof Choices !== 'undefined') {
        ['wfhFilterEmployeeSelect', 'wfhModalEmployeeSelect'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) {
                var instance = new Choices(el, {
                    searchEnabled: true,
                    itemSelectText: '',
                    shouldSort: false,
                    searchPlaceholderValue: '{{ __("Search employee...") }}'
                });
                if (id === 'wfhModalEmployeeSelect') {
                    wfhEmployeeChoices = instance;
                }
            }
        });
    }

    const wfhForm = document.getElementById('wfhSubmitForm');
    const wfhSubmitBtn = document.getElementById('wfhSubmitBtn');
    const wfhTitle = document.getElementById('wfhModalTitleText');

    function setWfhEmployee(employeeId) {
        var select = document.getElementById('wfhModalEmployeeSelect');
        if (!select) return;
        if (wfhEmployeeChoices) {
            wfhEmployeeChoices.removeActiveItems();
            if (employeeId) {
                wfhEmployeeChoices.setChoiceByValue(String(employeeId));
            }
        } else {
            select.value = employeeId || '';
        }
    }

    function resetWfhForm() {
        if (!wfhForm) return;
        wfhForm.action = wfhForm.getAttribute('data-store-url');
        var method = document.getElementById('wfhFormMethod');
        if (method) method.remove();
        if (wfhTitle) wfhTitle.textContent = wfhForm.getAttribute('data-store-title');
        if (wfhSubmitBtn) {
            wfhSubmitBtn.disabled = false;
            wfhSubmitBtn.textContent = wfhForm.getAttribute('data-store-btn');
        }
        var today = new Date().toISOString().slice(0, 10);
        var startInput = document.getElementById('wfhStartDate');
        var endInput = document.getElementById('wfhEndDate');
        if (startInput) startInput.value = today;
        if (endInput) endInput.value = today;
        var reason = wfhForm.querySelector('textarea[name="reason"]');
        if (reason) reason.value = '';
        setWfhEmployee('');
    }

    var wfhAddBtn = document.getElementById('wfhAddBtn');
    if (wfhAddBtn) {
        wfhAddBtn.addEventListener('click', resetWfhForm);
    }

    document.addEventListener('click', function (e) {
        var editBtn = e.target.closest('.wfh-edit-btn');
        if (!editBtn || !wfhForm) return;
        wfhForm.action = editBtn.getAttribute('data-update');
        var method = document.getElementById('wfhFormMethod');
        if (!method) {
            method = document.createElement('input');
            method.type = 'hidden';
            method.name = '_method';
            method.id = 'wfhFormMethod';
            method.value = 'PUT';
            wfhForm.appendChild(method);
        }
        if (wfhTitle) wfhTitle.textContent = '{{ __("Edit Work From Home") }}';
        if (wfhSubmitBtn) {
            wfhSubmitBtn.disabled = false;
            wfhSubmitBtn.textContent = '{{ __("Update") }}';
        }
        var startInput = document.getElementById('wfhStartDate');
        var endInput = document.getElementById('wfhEndDate');
        if (startInput) startInput.value = editBtn.getAttribute('data-start') || '';
        if (endInput) endInput.value = editBtn.getAttribute('data-end') || '';
        var reason = wfhForm.querySelector('textarea[name="reason"]');
        if (reason) reason.value = editBtn.getAttribute('data-reason') || '';
        setWfhEmployee(editBtn.getAttribute('data-employee-id'));
    });

    const startInput = document.getElementById('wfhStartDate');
    const endInput = document.getElementById('wfhEndDate');
    if (startInput && endInput) {
        startInput.addEventListener('change', function () {
            endInput.min = this.value;
            if (endInput.value < this.value) {
                endInput.value = this.value;
            }
        });
    }

    if (wfhForm && wfhSubmitBtn) {
        wfhForm.addEventListener('submit', function (e) {
            var empSelect = document.getElementById('wfhModalEmployeeSelect');
            if (empSelect && !empSelect.value) {
                e.preventDefault();
                empSelect.closest('.choices')?.querySelector('.choices__inner')?.click();
                return false;
            }
            wfhSubmitBtn.disabled = true;
            wfhSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Submitting...';
        });
    }

    document.addEventListener('click', function (e) {
        const actionBtn = e.target.closest('.wfh-action-btn');
        if (!actionBtn) return;

        const setText = function (id, value) {
            const el = document.getElementById(id);
            if (el) el.textContent = value || '-';
        };
        setText('wfhActionEmp', actionBtn.getAttribute('data-employee'));
        setText('wfhActionApplied', actionBtn.getAttribute('data-applied'));
        setText('wfhActionStart', actionBtn.getAttribute('data-start'));
        setText('wfhActionEnd', actionBtn.getAttribute('data-end'));
        setText('wfhActionReason', actionBtn.getAttribute('data-reason'));
        setText('wfhActionStatus', actionBtn.getAttribute('data-status'));

        const approveForm = document.getElementById('approveWfhForm');
        const rejectForm = document.getElementById('rejectWfhForm');
        const approveUrl = actionBtn.getAttribute('data-approve') || '';
        const rejectUrl = actionBtn.getAttribute('data-reject') || '';
        const alreadyApproved = (actionBtn.getAttribute('data-status') || '') === 'Approved';
        if (approveForm) {
            approveForm.action = approveUrl;
            approveForm.classList.toggle('d-none', !approveUrl || alreadyApproved);
        }
        if (rejectForm) {
            rejectForm.action = rejectUrl;
            rejectForm.classList.toggle('d-none', !rejectUrl);
        }
    });

    const bulkDeleteBtn = document.getElementById('wfhBulkDeleteBtn');
    const selectedCountEl = document.getElementById('wfhSelectedCount');
    const bulkDeleteForm = document.getElementById('wfhBulkDeleteForm');
    const bulkDeleteInputs = document.getElementById('wfhBulkDeleteInputs');

    function getRowCheckboxes() {
        return Array.from(document.querySelectorAll('.wfh-row-checkbox'));
    }

    function syncBulkDeleteUI() {
        const rowCheckboxes = getRowCheckboxes();
        const selectAllCb = document.getElementById('wfhSelectAll');
        const checked = rowCheckboxes.filter(function (cb) { return cb.checked; });
        const count = checked.length;
        if (selectedCountEl) selectedCountEl.textContent = count;
        if (bulkDeleteBtn) bulkDeleteBtn.style.display = count > 0 ? 'inline-flex' : 'none';
        if (selectAllCb) {
            selectAllCb.checked = rowCheckboxes.length > 0 && count === rowCheckboxes.length;
            selectAllCb.indeterminate = count > 0 && count < rowCheckboxes.length;
        }
    }

    document.addEventListener('change', function (e) {
        if (e.target && e.target.id === 'wfhSelectAll') {
            const isChecked = e.target.checked;
            getRowCheckboxes().forEach(function (cb) { cb.checked = isChecked; });
            syncBulkDeleteUI();
        } else if (e.target && e.target.classList.contains('wfh-row-checkbox')) {
            syncBulkDeleteUI();
        }
    });

    const confirmBulkDeleteBtn = document.getElementById('confirmBulkDeleteWfhBtn');
    const bulkDeleteModalEl = document.getElementById('bulkDeleteWfhModal');
    const bulkDeleteCountEl = document.getElementById('bulkDeleteWfhCount');

    if (bulkDeleteBtn && bulkDeleteModalEl) {
        bulkDeleteBtn.addEventListener('click', function () {
            const checked = getRowCheckboxes().filter(function (cb) { return cb.checked; });
            if (checked.length === 0) return;
            if (bulkDeleteCountEl) bulkDeleteCountEl.textContent = checked.length;
            bootstrap.Modal.getOrCreateInstance(bulkDeleteModalEl).show();
        });
    }

    if (confirmBulkDeleteBtn && bulkDeleteForm && bulkDeleteInputs) {
        confirmBulkDeleteBtn.addEventListener('click', function () {
            const checked = getRowCheckboxes().filter(function (cb) { return cb.checked; });
            if (checked.length === 0) return;
            bulkDeleteInputs.innerHTML = '';
            checked.forEach(function (cb) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = cb.value;
                bulkDeleteInputs.appendChild(input);
            });
            confirmBulkDeleteBtn.disabled = true;
            confirmBulkDeleteBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Deleting...';
            bulkDeleteForm.submit();
        });
    }
});
</script>
@endpush

