@extends('layouts.admin')

@section('page-title')
    {{ __('My Daily Work') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('My Daily Updates') }}</li>
@endsection

@section('action-button')
    <div class="d-flex align-items-center gap-3 flex-wrap" style="margin-top: -5px;">
        <button id="mainCreateBtn" data-bs-toggle="modal" data-bs-target="#addGeneralTaskModal" class="btn btn-sm btn-primary" data-bs-toggle="tooltip" title="{{ __('Create') }}">
            <i class="ti ti-plus"></i>
        </button>
    </div>
@endsection

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
    .hrm-updates-wrap * { font-family: 'Inter', sans-serif; }

    /* Page header */
    .hrm-page-hdr { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
    .hrm-page-hdr h4 { font-size: 1.1rem; font-weight: 800; color: #1e293b; margin: 0; display: flex; align-items: center; gap: 10px; }
    .hrm-page-hdr h4 i { color: #001a3b; }

    /* Stat pills */
    .hrm-stat-pills { display: flex; gap: 10px; flex-wrap: wrap; }
    .hrm-stat-pill { display: flex; align-items: center; gap: 7px; background: #fff; border: 1px solid #e8edf5; border-radius: 10px; padding: 8px 16px; font-size: 0.8rem; font-weight: 700; box-shadow: 0 2px 8px rgba(0,26,59,0.04); }
    .hrm-stat-pill .num { font-size: 1.1rem; font-weight: 800; }
    .hrm-stat-pill.approved .num { color: #059669; }
    .hrm-stat-pill.pending  .num { color: #d97706; }
    .hrm-stat-pill.rejected .num { color: #dc2626; }

    /* Primary Button */
    .hrm-btn-primary {
        background: linear-gradient(135deg, #001a3b, #1e3a8a);
        color: #fff; border: none; border-radius: 10px; padding: 8px 18px;
        font-size: 0.82rem; font-weight: 700; cursor: pointer;
        display: inline-flex; align-items: center; gap: 6px;
        transition: all 0.2s; box-shadow: 0 4px 14px rgba(0,26,59,0.25);
        text-decoration: none;
    }
    .hrm-btn-primary:hover { color: #fff; transform: translateY(-1px); }

    /* Action buttons */
    .hrm-icon-btn { width: 30px; height: 30px; border-radius: 8px; border: none; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-size: 0.82rem; transition: all 0.2s; text-decoration: none; }
    .hrm-icon-btn-primary { background: #dbeafe; color: #1d4ed8; }
    .hrm-icon-btn-primary:hover { background: #bfdbfe; color: #1d4ed8; }
    .hrm-icon-btn-danger  { background: #fee2e2; color: #b91c1c; }
    .hrm-icon-btn-danger:hover { background: #fecaca; color: #b91c1c; }

    /* Tabs styling */
    .hrm-tabs-nav {
        display: flex;
        gap: 8px;
        border-bottom: 2px solid #f1f5f9;
        margin-bottom: 24px;
        padding-bottom: 8px;
        flex-wrap: nowrap;
        overflow-x: auto;
    }
    .hrm-tab-btn {
        background: none;
        border: none;
        padding: 7px 14px;
        font-size: 0.8rem;
        font-weight: 700;
        color: #64748b;
        cursor: pointer;
        border-radius: 8px;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        gap: 5px;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .hrm-tab-btn.active {
        background: #eff6ff; color: #1e3a8a;
    }
    .hrm-tab-btn:hover:not(.active) {
        background: #f8fafc; color: #1e293b;
    }
    #addGeneralTaskRowBtn {
        width: 100% !important;
        max-width: 100% !important;
        height: auto !important;
        min-height: 44px !important;
        min-width: 0 !important;
        padding: 10px 16px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px;
        border-radius: 10px !important;
        background: #0284c7 !important;
        border: 1px solid #0284c7 !important;
        color: #fff !important;
        font-size: 0.9rem !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
        box-shadow: none !important;
    }
    #addGeneralTaskRowBtn:hover { background: #0369a1 !important; border-color: #0369a1 !important; color: #fff !important; }
    .hrm-tab-content { position: absolute; visibility: hidden; height: 0; overflow: hidden; opacity: 0; pointer-events: none; width: 100%; }
    .hrm-tab-content.active { position: static; visibility: visible; height: auto; overflow: visible; opacity: 1; pointer-events: auto; }

    /* Main card */
    .hrm-main-card {
        background: #fff; border-radius: 16px; border: 1px solid #e8edf5;
        box-shadow: 0 2px 12px rgba(0,26,59,0.05); overflow: hidden;
    }
    .hrm-card-hdr {
        padding: 18px 24px; border-bottom: 1px solid #f1f5f9;
        display: flex; align-items: center; gap: 16px;
        background: #fafbfd;
    }
    .hrm-card-hdr h5 { font-size: 0.95rem; font-weight: 700; color: #1e293b; margin: 0; display: flex; align-items: center; gap: 8px; }

    /* Table */
    .hrm-table { width: 100%; border-collapse: collapse; }
    .hrm-table th {
        background: #f8fafc; color: #6b7280; font-size: 0.72rem;
        font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
        padding: 12px 16px; text-align: left; border-bottom: 1px solid #f1f5f9;
        white-space: nowrap;
    }
    .hrm-table td { padding: 14px 16px; border-bottom: 1px solid #f8fafc; font-size: 0.84rem; color: #374151; vertical-align: middle; white-space: normal; word-break: break-word; }
    .hrm-table tr:last-child td { border-bottom: none; }
    .hrm-table tbody tr { transition: background 0.15s; }
    .hrm-table tbody tr:hover td { background: #fafbfd; }

    /* Status badges */
    .hrm-badge { display: inline-flex; align-items: center; gap: 5px; border-radius: 20px; padding: 4px 12px; font-size: 0.73rem; font-weight: 700; white-space: nowrap; }
    .hrm-badge-approved { background: #d1fae5; color: #065f46; }
    .hrm-badge-pending  { background: #fef3c7; color: #92400e; }
    .hrm-badge-rejected { background: #fee2e2; color: #991b1b; }

    .hrm-date-chip { display: inline-flex; align-items: center; gap: 5px; background: #f1f5f9; border-radius: 8px; padding: 4px 10px; font-size: 0.78rem; color: #475569; font-weight: 600; white-space: nowrap; }
    .hrm-project-link { font-weight: 700; color: #001a3b; font-size: 0.85rem; }
    .hrm-module-tag { background: #e0e7ff; color: #3730a3; border-radius: 6px; padding: 2px 9px; font-size: 0.76rem; font-weight: 700; display: inline-block; }
    .hrm-hours-tag { background: #fef3c7; color: #92400e; border-radius: 6px; padding: 3px 9px; font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; white-space: nowrap; }
    .hrm-work-text { font-size: 0.82rem; color: #475569; max-width: 340px; min-width: 180px; white-space: normal; word-break: break-word; overflow-wrap: anywhere; line-height: 1.45; }

    @media (max-width: 768px) {
        .hrm-table th, .hrm-table td { padding: 10px 12px; font-size: 0.8rem; }
        .hrm-work-text { max-width: 240px; min-width: 150px; }
    }

    /* Empty */
    .hrm-empty-cell { text-align: center; padding: 60px 20px; }
    .hrm-empty-cell .ico { width: 80px; height: 80px; background: linear-gradient(135deg, #e8f0fe, #c7d8f8); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; }
    .hrm-empty-cell .ico i { font-size: 2rem; color: #001a3b; }

    /* Modals */
    .hrm-modal .modal-content { border: none; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,0.15); overflow: visible; }
    .hrm-modal .modal-header { background: linear-gradient(135deg, #001a3b, #1e3a8a); padding: 20px 24px; border: none; border-top-left-radius: 16px; border-top-right-radius: 16px; }
    .hrm-modal .modal-title { color: #fff; font-weight: 700; font-size: 1rem; }
    .hrm-modal .btn-close { filter: brightness(0) invert(1); }
    .hrm-modal .modal-body { padding: 24px; overflow: visible; }
    .hrm-modal .modal-footer { padding: 16px 24px; background: #fafbfd; border-top: 1px solid #f1f5f9; border-bottom-left-radius: 16px; border-bottom-right-radius: 16px; }
    .hrm-modal-label { font-size: 0.8rem; font-weight: 700; color: #374151; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 6px; display: flex; align-items: center; gap: 6px; }
    .hrm-modal-label i { color: #001a3b; }
    .hrm-modal-input, .hrm-modal-select, .hrm-modal-textarea { width: 100%; border: 2px solid #e8edf5; border-radius: 10px; padding: 9px 13px; font-size: 0.85rem; color: #1e293b; background: #fafbfd; outline: none; transition: all 0.2s; font-family: 'Inter', sans-serif; }
    .hrm-modal-input:focus, .hrm-modal-select:focus, .hrm-modal-textarea:focus { border-color: #001a3b; background: #fff; box-shadow: 0 0 0 4px rgba(0,26,59,0.08); }
    .hrm-modal-textarea { resize: vertical; min-height: 90px; }
    .hrm-modal-btn-cancel { background: #f1f5f9; color: #374151; border: none; border-radius: 10px; padding: 9px 20px; font-size: 0.84rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.2s; }
    .hrm-modal-btn-cancel:hover { background: #e2e8f0; }
    .hrm-modal-btn-submit { background: linear-gradient(135deg, #001a3b, #1e3a8a); color: #fff; border: none; border-radius: 10px; padding: 9px 22px; font-size: 0.84rem; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 14px rgba(0,26,59,0.25); }
    .hrm-modal-btn-submit:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(0,26,59,0.35); }

    /* Filter bar buttons */
    .hrm-date-filter {
        width: auto;
        padding: 5px 10px;
        font-size: 0.8rem;
        cursor: pointer;
        min-width: 120px;
        max-width: 145px;
    }
    .hrm-to-label { font-weight: 600; font-size: 0.82rem; color: #64748b; white-space: nowrap; }
    .hrm-filter-btn {
        width: 32px;
        height: 32px;
        min-width: 32px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        transition: all 0.2s;
        text-decoration: none;
        flex-shrink: 0;
    }
    .hrm-filter-btn-primary { background: #1d4ed8; color: #fff; }
    .hrm-filter-btn-primary:hover { background: #1e40af; color: #fff; }
    .hrm-filter-btn-danger { background: #ef4444; color: #fff; }
    .hrm-filter-btn-danger:hover { background: #dc2626; color: #fff; }
    .hrm-export-pdf-btn {
        height: 40px; padding: 0 14px; border-radius: 10px;
        border: 1px solid #fecaca; background: #fef2f2; color: #b91c1c;
        display: inline-flex; align-items: center; gap: 6px;
        font-size: 0.8rem; font-weight: 700; text-decoration: none;
        transition: all 0.2s; flex-shrink: 0; white-space: nowrap;
    }
    .hrm-export-pdf-btn:hover { background: #dc2626; color: #fff; border-color: #dc2626; }

    /* Mobile Responsiveness */
    @media (max-width: 768px) {
        .hrm-page-hdr { flex-direction: column; align-items: flex-start; gap: 16px; }
        .hrm-page-hdr > div { width: 100%; display: flex; flex-direction: column; gap: 10px; }
        .hrm-stat-pills { flex-direction: column; align-items: stretch; }

        .row.align-items-center.mb-4.mt-4 > div { width: 100%; }
        .row.align-items-center.mb-4.mt-4 form { flex-wrap: wrap; gap: 8px; }
        .hrm-date-filter { flex: 1; min-width: 100px; max-width: none; }

        .hrm-card-hdr { flex-direction: column; align-items: flex-start; gap: 12px; }
        .hrm-card-hdr > div { width: 100%; }
        .hrm-card-hdr form { width: 100%; }
        .hrm-card-hdr form .input-group { width: 100% !important; }

        .hrm-tabs-nav { overflow-x: auto; }
    }

    .fade-in { animation: fadeIn 0.5s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="hrm-updates-wrap fade-in">


    {{-- Summary Cards & Filter --}}
    <div class="row align-items-center mb-4 mt-4">
        <div class="col-md-4">
            <h4 class="mb-0" style="font-size:1.1rem; font-weight:800; color:#1e293b;">
                <i class="ti ti-chart-pie" style="color:#001a3b;"></i> {{ __('Hours Summary') }}
            </h4>
        </div>
        <div class="col-md-8 text-md-end mt-3 mt-md-0">
            <form action="{{ route('projects.my_updates') }}" method="GET" class="d-inline-flex align-items-center gap-2 flex-wrap justify-content-end">
                <input type="date" name="start_date" id="filter_start_date" class="hrm-modal-input hrm-date-filter" value="{{ $startDate }}" onclick="this.showPicker()" required>
                <span class="text-muted hrm-to-label">{{ __('to') }}</span>
                <input type="date" name="end_date" id="filter_end_date" class="hrm-modal-input hrm-date-filter" value="{{ $endDate }}" onclick="this.showPicker()" required>
                <button type="submit" class="hrm-filter-btn hrm-filter-btn-primary" data-bs-toggle="tooltip" title="{{ __('Filter') }}">
                    <i class="ti ti-filter"></i>
                </button>
                <a href="{{ route('projects.my_updates') }}" class="hrm-filter-btn hrm-filter-btn-danger" data-bs-toggle="tooltip" title="{{ __('Reset') }}">
                    <i class="ti ti-refresh"></i>
                </a>
                <a href="{{ route('projects.my_updates.export_pdf', ['start_date' => $startDate, 'end_date' => $endDate]) }}"
                   id="exportDailyWorkPdfBtn"
                   class="hrm-export-pdf-btn"
                   data-base-url="{{ route('projects.my_updates.export_pdf') }}"
                   data-bs-toggle="tooltip"
                   title="{{ __('Export filtered data as PDF') }}">
                    <i class="ti ti-file-type-pdf"></i> {{ __('Export PDF') }}
                </a>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Available Hours -->
        <div class="col-lg-4 col-md-6 mb-3">
            <div style="background:#fff; border-radius:16px; border:1px solid #e8edf5; padding:20px; box-shadow:0 2px 12px rgba(0,26,59,0.05); display:flex; align-items:center; gap:16px;">
                <div style="width:50px; height:50px; background:#eff6ff; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#1d4ed8; font-size:1.5rem;">
                    <i class="ti ti-calendar-time"></i>
                </div>
                <div>
                    <p style="margin:0; font-size:0.8rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.04em;">{{ __('Total Available Hours') }}</p>
                    @php
                        $ah = (float)$totalAvailableHours;
                        $ahH = (int)floor($ah); $ahM = (int)round(($ah-$ahH)*60);
                        $ahLabel = ($ahH > 0 && $ahM > 0) ? $ahH.'h '.$ahM.'min' : ($ahH > 0 ? $ahH.'h' : $ahM.'min');
                    @endphp
                    <h3 style="margin:0; font-size:1.5rem; font-weight:800; color:#1e293b;">{{ $ahLabel }}</h3>
                    @php
                        $breakCaption = ($startDate && $endDate && $startDate === $endDate)
                            ? __('Break: :min min deducted', ['min' => \App\Models\AttendanceEmployee::workUpdateBreakMinutes($startDate)])
                            : __('Break deducted per day');
                    @endphp
                    <small style="font-size:0.72rem; color:#64748b; font-weight:600;">{{ $breakCaption }}</small>
                </div>
            </div>
        </div>
        <!-- Logged Hours -->
        <div class="col-lg-4 col-md-6 mb-3">
            <div style="background:#fff; border-radius:16px; border:1px solid #e8edf5; padding:20px; box-shadow:0 2px 12px rgba(0,26,59,0.05); display:flex; align-items:center; gap:16px;">
                <div style="width:50px; height:50px; background:#fef3c7; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#b45309; font-size:1.5rem;">
                    <i class="ti ti-clock"></i>
                </div>
                <div>
                    <p style="margin:0; font-size:0.8rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.04em;">{{ __('Working / Logged Hours') }}</p>
                    @php
                        $wh = (float)$totalWorkingHours;
                        $whH = (int)floor($wh); $whM = (int)round(($wh-$whH)*60);
                        $whLabel = ($whH > 0 && $whM > 0) ? $whH.'h '.$whM.'min' : ($whH > 0 ? $whH.'h' : $whM.'min');
                    @endphp
                    <h3 style="margin:0; font-size:1.5rem; font-weight:800; color:#1e293b;">{{ $whLabel }}</h3>
                </div>
            </div>
        </div>
        <!-- Remaining Hours -->
        <div class="col-lg-4 col-md-6 mb-3">
            @php
                $isOvertime = $remainingHours < 0;
                $cardBg = $isOvertime ? '#fef2f2' : '#fff';
                $iconBg = $isOvertime ? '#fee2e2' : '#d1fae5';
                $iconColor = $isOvertime ? '#dc2626' : '#059669';
                $titleText = $isOvertime ? __('Exceeded / Overtime') : __('Remaining Hours');
                $displayHours = $isOvertime ? abs($remainingHours) : $remainingHours;
            @endphp
            <div style="background:{{ $cardBg }}; border-radius:16px; border:1px solid {{ $isOvertime ? '#fca5a5' : '#e8edf5' }}; padding:20px; box-shadow:0 2px 12px rgba(0,26,59,0.05); display:flex; align-items:center; gap:16px; transition:all 0.3s;">
                <div style="width:50px; height:50px; background:{{ $iconBg }}; border-radius:12px; display:flex; align-items:center; justify-content:center; color:{{ $iconColor }}; font-size:1.5rem;">
                    <i class="ti {{ $isOvertime ? 'ti-alert-triangle' : 'ti-chart-arcs' }}"></i>
                </div>
                <div>
                    <p style="margin:0; font-size:0.8rem; font-weight:700; color:{{ $isOvertime ? '#b91c1c' : '#64748b' }}; text-transform:uppercase; letter-spacing:0.04em;">
                        {{ $titleText }}
                    </p>
                    <h3 style="margin:0; font-size:1.5rem; font-weight:800; color:{{ $isOvertime ? '#991b1b' : '#1e293b' }};">
                        @php
                            $rh = (float)$displayHours;
                            $rhH = (int)floor($rh); $rhM = (int)round(($rh-$rhH)*60);
                            $rhLabel = ($rhH > 0 && $rhM > 0) ? $rhH.'h '.$rhM.'min' : ($rhH > 0 ? $rhH.'h' : ($rhM > 0 ? $rhM.'min' : '0h'));
                        @endphp
                        {{ $rhLabel }}
                    </h3>
                </div>
            </div>
        </div>
    </div>

    <div class="hrm-tabs-nav">
        <button class="hrm-tab-btn active" onclick="switchTab(event, 'general-tasks-tab')">
            <i class="ti ti-checklist"></i> {{ __('General Daily Tasks') }}
        </button>
        <button class="hrm-tab-btn" onclick="switchTab(event, 'project-updates-tab')">
            <i class="ti ti-calendar-event"></i> {{ __('Project Daily Updates') }}
        </button>
    </div>

    {{-- Project Daily Updates Tab --}}
    <div id="project-updates-tab" class="hrm-tab-content">
        {{-- Status Pills --}}
        @php
            $approvedCount = $updates->where('status', 'approved')->count();
            $pendingCount  = $updates->where('status', 'pending')->count();
            $rejectedCount = $updates->where('status', 'rejected')->count();
        @endphp
        <div class="row mb-1 mt-4">
            <!-- Approved -->
            <div class="col-lg-4 col-md-6 mb-3">
                <div style="background:#fff; border-radius:16px; border:1px solid #e8edf5; padding:20px; box-shadow:0 2px 12px rgba(0,26,59,0.05); display:flex; align-items:center; gap:16px;">
                    <div style="width:50px; height:50px; background:#d1fae5; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#059669; font-size:1.5rem;">
                        <i class="ti ti-circle-check"></i>
                    </div>
                    <div>
                        <p style="margin:0; font-size:0.8rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.04em;">{{ __('Approved') }}</p>
                        <h3 style="margin:0; font-size:1.5rem; font-weight:800; color:#1e293b;">{{ $approvedCount }}</h3>
                    </div>
                </div>
            </div>
            <!-- Pending -->
            <div class="col-lg-4 col-md-6 mb-3">
                <div style="background:#fff; border-radius:16px; border:1px solid #e8edf5; padding:20px; box-shadow:0 2px 12px rgba(0,26,59,0.05); display:flex; align-items:center; gap:16px;">
                    <div style="width:50px; height:50px; background:#fef3c7; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#d97706; font-size:1.5rem;">
                        <i class="ti ti-clock"></i>
                    </div>
                    <div>
                        <p style="margin:0; font-size:0.8rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.04em;">{{ __('Pending') }}</p>
                        <h3 style="margin:0; font-size:1.5rem; font-weight:800; color:#1e293b;">{{ $pendingCount }}</h3>
                    </div>
                </div>
            </div>
            <!-- Rejected -->
            <div class="col-lg-4 col-md-6 mb-3">
                <div style="background:#fff; border-radius:16px; border:1px solid #e8edf5; padding:20px; box-shadow:0 2px 12px rgba(0,26,59,0.05); display:flex; align-items:center; gap:16px;">
                    <div style="width:50px; height:50px; background:#fee2e2; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#dc2626; font-size:1.5rem;">
                        <i class="ti ti-circle-x"></i>
                    </div>
                    <div>
                        <p style="margin:0; font-size:0.8rem; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.04em;">{{ __('Rejected') }}</p>
                        <h3 style="margin:0; font-size:1.5rem; font-weight:800; color:#1e293b;">{{ $rejectedCount }}</h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="hrm-main-card">
            <div class="hrm-card-hdr">
                <h5>{{ __('Project Daily Updates') }}</h5>
                <span style="background:#f1f5f9; color:#475569; border-radius:8px; padding:4px 12px; font-size:0.78rem; font-weight:700; margin-left:auto;">
                    {{ $updates->count() }} {{ __('records') }}
                </span>
            </div>
            <div style="overflow-x:auto;">
                <table class="hrm-table" id="pc-dt-simple">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Project') }}</th>
                            <th>{{ __('Module') }}</th>
                            <th>{{ __('Work Done') }}</th>
                            <th>{{ __('Hours') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($updates as $update)
                        <tr>
                            <td>
                                <span class="hrm-date-chip">
                                    <i class="ti ti-calendar"></i>
                                    {{ \Auth::user()->dateFormat($update->work_date) }}
                                </span>
                                @if($update->created_at)
                                    @php
                                        $isLateSubmission = $update->created_at->toDateString() > \Carbon\Carbon::parse($update->work_date)->toDateString();
                                    @endphp
                                    <div class="mt-1">
                                        @if($isLateSubmission)
                                            <span class="badge" style="background:#fef3c7;color:#92400e;font-size:0.71rem;font-weight:600;border:1px solid #fde68a;">
                                                <i class="ti ti-clock-exclamation me-1"></i>{{ __('Added on') }} {{ $update->created_at->format('d M Y, h:i A') }}
                                            </span>
                                        @else
                                            <span class="text-muted" style="font-size:0.72rem;">
                                                <i class="ti ti-clock me-1"></i>{{ __('Added') }} {{ $update->created_at->format('d M Y, h:i A') }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="hrm-project-link">{{ $update->project->project_name ?? '-' }}</span>
                            </td>
                            <td>
                                <span class="hrm-module-tag">{{ $update->module->module_name ?? '-' }}</span>
                            </td>
                            <td>
                                <div class="hrm-work-text">{{ $update->work_done }}</div>
                                @include('projects.partials.work_attachments', ['attachments' => $update->attachments])
                            </td>
                            <td>
                                <span class="hrm-hours-tag"><i class="ti ti-clock me-1"></i>{{ $update->hours_worked }}h</span>
                            </td>
                            <td>
                                @if($update->status == 'approved')
                                    <span class="hrm-badge hrm-badge-approved"><i class="ti ti-circle-check"></i> {{ __('Approved') }}</span>
                                @elseif($update->status == 'rejected')
                                    <span class="hrm-badge hrm-badge-rejected"><i class="ti ti-circle-x"></i> {{ __('Rejected') }}</span>
                                @else
                                    <span class="hrm-badge hrm-badge-pending"><i class="ti ti-clock"></i> {{ __('Pending') }}</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                        @if($updates->count() == 0)
                        <tr>
                            <td colspan="6" class="hrm-empty-cell">
                                <div class="ico"><i class="ti ti-report-off"></i></div>
                                <h6 style="color:#374151; font-weight:700; margin-bottom:4px;">{{ __('No Updates Found') }}</h6>
                                <p style="color:#6b7280; font-size:0.83rem; margin:0;">{{ __('Submit daily updates from your project page.') }}</p>
                            </td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- General Daily Tasks Tab --}}
    <div id="general-tasks-tab" class="hrm-tab-content active">
        <div class="hrm-main-card">
            <div class="hrm-card-hdr">
                <h5><i class="ti ti-checklist" style="color:#001a3b;"></i> {{ __('General Daily Tasks') }}</h5>
                <span style="background:#f1f5f9; color:#475569; border-radius:8px; padding:4px 12px; font-size:0.78rem; font-weight:700; margin-left:auto;">
                    {{ $generalTasks->count() }} {{ __('records') }}
                </span>
            </div>
            <div style="overflow-x:auto;">
                <table class="hrm-table" id="pc-dt-simple2">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Project Name') }}</th>
                            <th>{{ __('Task Title') }}</th>
                            <th>{{ __('Description') }}</th>
                            <th>{{ __('Hours') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($generalTasks as $task)
                        <tr>
                            <td>
                                <span class="hrm-date-chip">
                                    <i class="ti ti-calendar"></i>
                                    {{ \Auth::user()->dateFormat($task->work_date) }}
                                </span>
                                @if($task->created_at)
                                    @php
                                        $isLateTaskSubmission = $task->created_at->toDateString() > \Carbon\Carbon::parse($task->work_date)->toDateString();
                                    @endphp
                                    <div class="mt-1">
                                        @if($isLateTaskSubmission)
                                            <span class="badge" style="background:#fef3c7;color:#92400e;font-size:0.71rem;font-weight:600;border:1px solid #fde68a;">
                                                <i class="ti ti-clock-exclamation me-1"></i>{{ __('Added on') }} {{ $task->created_at->format('d M Y, h:i A') }}
                                            </span>
                                        @else
                                            <span class="text-muted" style="font-size:0.72rem;">
                                                <i class="ti ti-clock me-1"></i>{{ __('Added') }} {{ $task->created_at->format('d M Y, h:i A') }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span class="hrm-project-link">{{ $task->project_name ?? '-' }}</span>
                            </td>
                            <td>
                                <span style="font-weight:700; color:#1e293b;">{{ $task->task_title }}</span>
                            </td>
                            <td>
                                <div class="hrm-work-text">{{ $task->task_description }}</div>
                                @include('projects.partials.work_attachments', ['attachments' => $task->attachments])
                            </td>
                            <td>
                                @php
                                    $d = (float)$task->duration;
                                    $dHrs = (int)floor($d);
                                    $dMins = (int)round(($d - $dHrs) * 60);
                                    if ($dHrs > 0 && $dMins > 0) {
                                        $dLabel = $dHrs . 'h ' . $dMins . 'min';
                                    } elseif ($dHrs > 0) {
                                        $dLabel = $dHrs . ($dHrs == 1 ? ' hr' : ' hrs');
                                    } else {
                                        $dLabel = $dMins . ' min';
                                    }
                                @endphp
                                <span class="hrm-hours-tag"><i class="ti ti-clock me-1"></i>{{ $dLabel }}</span>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editGeneralTaskModal_{{ $task->id }}" data-bs-toggle="tooltip" title="{{ __('Edit') }}">
                                        <i class="ti ti-pencil"></i>
                                    </button>
                                    
                                    {!! Form::open(['method' => 'DELETE', 'route' => ['general-daily-tasks.destroy', $task->id], 'id' => 'delete-task-'.$task->id, 'style' => 'display:inline']) !!}
                                    <a href="#" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" title="{{ __('Delete') }}"
                                       onclick="event.preventDefault(); if(confirm('{{ __('Are you sure you want to delete this task?') }}')) { document.getElementById('delete-task-{{ $task->id }}').submit(); }">
                                        <i class="ti ti-trash"></i>
                                    </a>
                                    {!! Form::close() !!}
                                </div>
                            </td>
                        </tr>
                        @endforeach
                        @if($generalTasks->count() == 0)
                        <tr>
                            <td colspan="6" class="hrm-empty-cell">
                                <div class="ico"><i class="ti ti-report-off"></i></div>
                                <h6 style="color:#374151; font-weight:700; margin-bottom:4px;">{{ __('No General Tasks Found') }}</h6>
                                <p style="color:#6b7280; font-size:0.83rem; margin:0;">{{ __('Click "Add Daily Task" to log your general operational tasks.') }}</p>
                            </td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Add Project Daily Update Modal --}}
<div class="modal fade hrm-modal" id="addProjectUpdateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-plus me-2"></i>{{ __('Submit Daily Update') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="" method="POST" id="projectUpdateForm" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-building"></i> {{ __('Project') }}</label>
                        <select name="project_id" id="project_id_select" class="hrm-modal-select" required onchange="updateModuleDropdown()">
                            <option value="">{{ __('Select Project') }}</option>
                            @foreach($myProjects as $project)
                                <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-layout-grid"></i> {{ __('Module') }}</label>
                        <select name="module_id" id="module_id_select" class="hrm-modal-select" required disabled>
                            <option value="">{{ __('Select Module') }}</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-calendar"></i> {{ __('Work Date') }}</label>
                        <input type="date" name="work_date" class="hrm-modal-input" style="cursor:pointer;" value="{{ request('work_date', date('Y-m-d')) }}" onclick="this.showPicker()" required>
                    </div>
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-file-text"></i> {{ __('Work Done') }}</label>
                        <textarea name="work_done" class="hrm-modal-textarea" required placeholder="{{ __('Describe what you completed today...') }}"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-clock"></i> {{ __('Hours Worked') }}</label>
                        <input type="number" step="0.1" name="hours_worked" class="hrm-modal-input" required placeholder="e.g. 7.5">
                    </div>
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-paperclip"></i> {{ __('Documents / Screenshots (Optional)') }}</label>
                        <div class="hrm-multi-upload">
                            <input type="file" name="attachments[]" class="d-none hrm-multi-file-store" accept="image/*,.pdf" multiple>
                            <input type="file" class="d-none hrm-multi-file-picker" accept="image/*,.pdf" multiple>
                            <button type="button" class="hrm-add-doc-btn" onclick="this.previousElementSibling.click()" style="border:1px dashed #2563eb; background:#eff6ff; color:#1d4ed8; border-radius:10px; padding:7px 14px; font-size:0.8rem; font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                <i class="ti ti-upload"></i> {{ __('Add Document / Screenshot') }}
                            </button>
                            <small class="text-muted d-block mt-1" style="font-size:0.74rem;">{{ __('Click again to add multiple images or PDFs (max 10MB each).') }}</small>
                            <div class="hrm-selected-files d-flex flex-wrap gap-2 mt-2"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="hrm-modal-btn-cancel" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <button type="submit" class="hrm-modal-btn-submit"><i class="ti ti-send"></i> {{ __('Submit Update') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Add General Daily Task Modal --}}
<div class="modal fade hrm-modal" id="addGeneralTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-plus me-2"></i>{{ __('Add Daily Work') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="generalTaskForm" action="{{ route('general-daily-tasks.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-calendar"></i> {{ __('Work Date') }}</label>
                        <input type="date" name="work_date" id="general_work_date" class="hrm-modal-input" style="cursor:pointer;" value="{{ $defaultWorkDate }}" max="{{ $maxWorkDate }}" onclick="this.showPicker()" required>
                    </div>

                    <div class="mb-3 p-3 rounded-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
                        <label class="hrm-modal-label"><i class="ti ti-clock"></i> {{ __('Total Day Time Duration') }}</label>
                        <div id="dayDurationDisplay" class="hrm-modal-input" style="background:#eef2f7; color:#334155; cursor:default;">0 Hours 0 Minutes</div>
                        <small id="attendanceDurationHint" class="d-block mt-2 text-muted fw-semibold" style="font-size:0.78rem;"></small>
                        <input type="hidden" name="total_day_minutes" id="total_day_minutes_hidden" value="0" required>
                    </div>

                    <label class="hrm-modal-label mb-1"><i class="ti ti-list-check"></i> {{ __('Work for this day') }}</label>
                    <p id="newWorkIntro" class="text-muted mb-2" style="font-size:0.78rem;">{{ __('Each row is either project work or other work. The times must add up to the day.') }}</p>

                    <div id="general-tasks-rows" class="d-flex flex-column gap-3 mb-3">
                        <div class="general-task-item p-3 rounded-3" style="border:1px solid #e2e8f0; background:#fff;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold small text-primary task-row-badge">{{ __('Work #1') }}</span>
                            </div>
                            <div class="mb-2">
                                <label class="hrm-modal-label"><i class="ti ti-category"></i> {{ __('Work type') }}</label>
                                <select name="tasks[0][kind]" class="hrm-modal-input task-kind-select" style="cursor:pointer;" onchange="toggleTaskKind(this)">
                                    @if($myProjects->isNotEmpty())
                                        <option value="project" selected>{{ __('Project') }}</option>
                                        <option value="other">{{ __('Other work') }}</option>
                                    @else
                                        <option value="other" selected>{{ __('Other work') }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="task-project-fields" @if($myProjects->isEmpty()) style="display:none;" @endif>
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="hrm-modal-label"><i class="ti ti-building"></i> {{ __('Project') }}</label>
                                        <select name="tasks[0][project_id]" class="hrm-modal-input task-project-select" style="cursor:pointer;" @if($myProjects->isEmpty()) disabled @else required @endif onchange="fillRowModules(this)">
                                            <option value="">{{ __('Select Project') }}</option>
                                            @foreach($myProjects as $project)
                                                <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="hrm-modal-label"><i class="ti ti-layout-grid"></i> {{ __('Module') }}</label>
                                        <select name="tasks[0][module_id]" class="hrm-modal-input task-module-select" style="cursor:pointer;" @if($myProjects->isEmpty()) disabled @endif>
                                            <option value="">{{ __('Select project first') }}</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="hrm-modal-label"><i class="ti ti-file-text"></i> {{ __('Work Done') }}</label>
                                    <textarea name="tasks[0][work_done]" class="hrm-modal-textarea" rows="2" @if($myProjects->isEmpty()) disabled @else required @endif placeholder="{{ __('What did you finish on this project?') }}"></textarea>
                                </div>
                            </div>
                            <div class="task-other-fields" @if($myProjects->isNotEmpty()) style="display:none;" @endif>
                                <div class="mb-2">
                                    <label class="hrm-modal-label"><i class="ti ti-heading"></i> {{ __('Task Title') }}</label>
                                    <input type="text" name="tasks[0][task_title]" class="hrm-modal-input" @if($myProjects->isNotEmpty()) disabled @else required @endif placeholder="{{ __('e.g. Meeting, server setup, training') }}">
                                </div>
                                <div class="mb-2">
                                    <label class="hrm-modal-label"><i class="ti ti-file-text"></i> {{ __('Task Description (Optional)') }}</label>
                                    <textarea name="tasks[0][task_description]" class="hrm-modal-textarea" rows="2" @if($myProjects->isNotEmpty()) disabled @endif placeholder="{{ __('Provide description of the task...') }}"></textarea>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="hrm-modal-label"><i class="ti ti-clock"></i> {{ __('Hours') }}</label>
                                    <select name="tasks[0][hours]" class="hrm-modal-input task-hours-select" style="cursor:pointer;" onchange="recalcTaskDurationMatch()">
                                        @for($h = 0; $h <= 16; $h++)
                                            <option value="{{ $h }}">{{ $h }}h</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="hrm-modal-label"><i class="ti ti-clock"></i> {{ __('Minutes') }}</label>
                                    <select name="tasks[0][minutes]" class="hrm-modal-input task-minutes-select" style="cursor:pointer;" onchange="recalcTaskDurationMatch()">
                                        @for($m = 0; $m < 60; $m++)
                                            <option value="{{ $m }}">{{ $m }}m</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="mt-2">
                                <label class="hrm-modal-label"><i class="ti ti-paperclip"></i> {{ __('Documents / Screenshots (Optional)') }}</label>
                                <div class="hrm-multi-upload">
                                    <input type="file" name="tasks[0][attachments][]" class="d-none hrm-multi-file-store task-attachments-input" accept="image/*,.pdf" multiple>
                                    <input type="file" class="d-none hrm-multi-file-picker" accept="image/*,.pdf" multiple>
                                    <button type="button" class="hrm-add-doc-btn" onclick="this.previousElementSibling.click()" style="border:1px dashed #2563eb; background:#eff6ff; color:#1d4ed8; border-radius:10px; padding:6px 13px; font-size:0.78rem; font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                        <i class="ti ti-upload"></i> {{ __('Add Document / Screenshot') }}
                                    </button>
                                    <div class="hrm-selected-files d-flex flex-wrap gap-2 mt-2"></div>
                                </div>
                                <div class="task-existing-attachments d-flex flex-wrap gap-2 mt-2" data-row-idx="0"></div>
                            </div>
                        </div>
                    </div>

                    <button type="button" id="addGeneralTaskRowBtn" class="mb-3">
                        <i class="ti ti-plus"></i> {{ __('Add more') }}
                    </button>

                    <div id="taskDurationMatchBar" class="p-2 px-3 rounded-3 small fw-semibold d-flex justify-content-between align-items-center flex-wrap gap-2" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a;">
                        <span id="taskMatchSummary">Day Time: 8h 0m | Tasks Total: 0h 0m</span>
                        <span id="taskMatchStatus">Remaining: 8h 0m</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="hrm-modal-btn-cancel" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <button type="submit" id="submitGeneralTasksBtn" class="hrm-modal-btn-submit" disabled><i class="ti ti-send"></i> {{ __('Submit') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit General Daily Task Modals --}}
@foreach ($generalTasks as $task)
<div class="modal fade hrm-modal" id="editGeneralTaskModal_{{ $task->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti ti-pencil me-2"></i>{{ __('Edit General Daily Task') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('general-daily-tasks.update', $task->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-calendar"></i> {{ __('Work Date') }}</label>
                        <input type="date" name="work_date" class="hrm-modal-input" style="cursor:pointer;" value="{{ $task->work_date }}" onclick="this.showPicker()" required>
                    </div>
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-clock"></i> {{ __('Time Duration') }}</label>
                        @php
                            $editHours = floor($task->duration);
                            $editMins = round(($task->duration - $editHours) * 60);
                            // Round to nearest 5
                            $editMins = round($editMins / 5) * 5;
                            if ($editMins >= 60) { $editHours++; $editMins = 0; }
                        @endphp
                        <div style="display:flex; gap:10px; align-items:center;">
                            <div style="flex:1;">
                                <select id="edit_hours_{{ $task->id }}" class="hrm-modal-input" style="cursor:pointer;" onchange="updateEditDuration({{ $task->id }})">
                                    @for($h = 0; $h <= 12; $h++)
                                        <option value="{{ $h }}" {{ $editHours == $h ? 'selected' : '' }}>{{ $h }} {{ $h == 1 ? 'Hour' : 'Hours' }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div style="flex:1;">
                                <select id="edit_minutes_{{ $task->id }}" class="hrm-modal-input" style="cursor:pointer;" onchange="updateEditDuration({{ $task->id }})">
                                    @foreach([0,5,10,15,20,25,30,35,40,45,50,55] as $m)
                                        <option value="{{ $m }}" {{ $editMins == $m ? 'selected' : '' }}>{{ $m }} Minutes</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <input type="hidden" name="duration" id="edit_duration_hidden_{{ $task->id }}" value="{{ $task->duration }}" required>
                        <small id="edit_duration_display_{{ $task->id }}" style="color:#6366f1; font-weight:600; margin-top:6px; display:block;">
                            @if($editHours > 0 && $editMins > 0)
                                {{ $editHours }} hr {{ $editMins }} min
                            @elseif($editHours > 0)
                                {{ $editHours }} {{ $editHours == 1 ? 'hr' : 'hrs' }}
                            @elseif($editMins > 0)
                                {{ $editMins }} min
                            @endif
                        </small>
                    </div>
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-heading"></i> {{ __('Task Title') }}</label>
                        <input type="text" name="task_title" class="hrm-modal-input" value="{{ $task->task_title }}" required placeholder="{{ __('e.g. Code refactoring, Server Setup') }}">
                    </div>
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-file-text"></i> {{ __('Task Description') }}</label>
                        <textarea name="task_description" class="hrm-modal-textarea" rows="4" required placeholder="{{ __('Provide description of the task...') }}">{{ $task->task_description }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="hrm-modal-label"><i class="ti ti-paperclip"></i> {{ __('Documents / Screenshots (Optional)') }}</label>
                        <input type="hidden" name="keep_attachments_present" value="1">
                        @if(is_array($task->attachments) && count($task->attachments) > 0)
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                @foreach($task->attachments as $att)
                                    @if(is_array($att) && !empty($att['path']))
                                        <span class="badge d-inline-flex align-items-center gap-1" style="background:#f1f5f9;color:#1e293b;border:1px solid #cbd5e1;padding:5px 8px;border-radius:8px;font-weight:600;">
                                            <input type="hidden" name="keep_attachments[]" value="{{ $att['path'] }}">
                                            <a href="{{ asset('storage/' . ltrim($att['path'], '/')) }}" target="_blank" style="color:#1e293b;text-decoration:none;">{{ \Illuminate\Support\Str::limit($att['name'] ?? basename($att['path']), 22) }}</a>
                                            <button type="button" onclick="this.closest('span').remove()" style="border:none;background:none;color:#dc2626;padding:0 2px;cursor:pointer;font-weight:800;">&times;</button>
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                        <div class="hrm-multi-upload">
                            <input type="file" name="attachments[]" class="d-none hrm-multi-file-store" accept="image/*,.pdf" multiple>
                            <input type="file" class="d-none hrm-multi-file-picker" accept="image/*,.pdf" multiple>
                            <button type="button" class="hrm-add-doc-btn" onclick="this.previousElementSibling.click()" style="border:1px dashed #2563eb; background:#eff6ff; color:#1d4ed8; border-radius:10px; padding:7px 14px; font-size:0.8rem; font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                <i class="ti ti-upload"></i> {{ __('Add Document / Screenshot') }}
                            </button>
                            <small class="text-muted d-block mt-1" style="font-size:0.74rem;">{{ __('Click again to add multiple images or PDFs (max 10MB each).') }}</small>
                            <div class="hrm-selected-files d-flex flex-wrap gap-2 mt-2"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="hrm-modal-btn-cancel" data-bs-dismiss="modal">{{ __('Close') }}</button>
                    <button type="submit" class="hrm-modal-btn-submit"><i class="ti ti-device-floppy"></i> {{ __('Save Changes') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@php
    $dailyEmployeeId = (string) (\Auth::user()->employee->id ?? 0);
    $projectModuleMap = $myProjects->mapWithKeys(function ($project) use ($dailyEmployeeId) {
        $modules = $project->modules->filter(function ($module) use ($dailyEmployeeId) {
            $ids = array_map('strval', (array) ($module->employee_ids ?? []));
            return in_array($dailyEmployeeId, $ids, true);
        })->map(function ($module) {
            return ['id' => $module->id, 'name' => $module->module_name];
        })->values();
        return [$project->id => $modules];
    });
    $myProjectOptions = $myProjects->map(function ($project) {
        return ['id' => $project->id, 'name' => $project->project_name];
    })->values();
@endphp
<script>
    const projectModules = @json($projectModuleMap);
    const myProjectList = @json($myProjectOptions);

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function renderMultiUploadList(wrap) {
        var store = wrap.querySelector('.hrm-multi-file-store');
        var list = wrap.querySelector('.hrm-selected-files');
        if (!store || !list) return;
        list.innerHTML = '';
        Array.from(store.files || []).forEach(function(file, index) {
            var chip = document.createElement('span');
            chip.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:4px 9px;border-radius:8px;background:#f8fafc;border:1px solid #cbd5e1;font-size:0.75rem;font-weight:600;color:#1e293b;max-width:240px;';
            var isImg = file.type && file.type.indexOf('image/') === 0;
            var iconHtml = isImg
                ? '<i class="ti ti-photo" style="color:#2563eb;font-size:0.95rem;flex-shrink:0;"></i>'
                : '<i class="ti ti-file-type-pdf" style="color:#dc2626;font-size:0.95rem;flex-shrink:0;"></i>';
            chip.innerHTML = iconHtml
                + '<span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="' + escapeHtml(file.name) + '">' + escapeHtml(file.name) + '</span>'
                + '<button type="button" data-remove-idx="' + index + '" style="border:none;background:none;color:#dc2626;padding:0 2px;cursor:pointer;font-weight:800;line-height:1;">&times;</button>';
            chip.querySelector('button').addEventListener('click', function() {
                var dt = new DataTransfer();
                Array.from(store.files || []).forEach(function(f, i) {
                    if (i !== index) dt.items.add(f);
                });
                store.files = dt.files;
                renderMultiUploadList(wrap);
            });
            list.appendChild(chip);
        });
    }

    document.addEventListener('change', function(e) {
        if (!e.target || !e.target.classList.contains('hrm-multi-file-picker')) return;
        var wrap = e.target.closest('.hrm-multi-upload');
        if (!wrap) return;
        var store = wrap.querySelector('.hrm-multi-file-store');
        if (!store) return;
        var dt = new DataTransfer();
        var seen = {};
        Array.from(store.files || []).forEach(function(f) {
            var key = f.name + '|' + f.size + '|' + f.lastModified;
            seen[key] = true;
            dt.items.add(f);
        });
        Array.from(e.target.files || []).forEach(function(f) {
            var key = f.name + '|' + f.size + '|' + f.lastModified;
            if (!seen[key]) {
                seen[key] = true;
                dt.items.add(f);
            }
        });
        store.files = dt.files;
        e.target.value = '';
        renderMultiUploadList(wrap);
    });

    function projectOptionsHtml() {
        var html = '<option value="">{{ __('Select Project') }}</option>';
        (myProjectList || []).forEach(function(project) {
            html += '<option value="' + project.id + '">' + escapeHtml(project.name) + '</option>';
        });
        return html;
    }

    function fillRowModules(projectSelect, selectedModuleId, selectedModuleName) {
        var row = projectSelect.closest('.general-task-item');
        var moduleSelect = row.querySelector('.task-module-select');
        if (!moduleSelect) return;
        var modules = (projectModules && projectModules[projectSelect.value]) || [];
        var selected = selectedModuleId ? String(selectedModuleId) : '';
        if (!projectSelect.value) {
            moduleSelect.innerHTML = '<option value="">{{ __('Select project first') }}</option>';
            moduleSelect.required = true;
            return;
        }
        if (!modules.length && !selected) {
            moduleSelect.innerHTML = '<option value="">{{ __('No module assigned (required)') }}</option>';
            moduleSelect.required = true;
            return;
        }
        var html = modules.length === 1 && !selected ? '' : '<option value="">{{ __('Select Module') }}</option>';
        var found = false;
        modules.forEach(function(module) {
            var isSelected = String(module.id) === selected || (modules.length === 1 && !selected);
            if (String(module.id) === selected) found = true;
            html += '<option value="' + module.id + '"' + (isSelected ? ' selected' : '') + '>' + escapeHtml(module.name) + '</option>';
        });
        if (selected && !found) {
            html += '<option value="' + selected + '" selected>' + escapeHtml(selectedModuleName || '{{ __('Module') }}') + '</option>';
        }
        moduleSelect.innerHTML = html;
        moduleSelect.required = true;
    }

    function toggleTaskKind(select) {
        var row = select.closest('.general-task-item');
        var isProject = select.value === 'project';
        var projectBox = row.querySelector('.task-project-fields');
        var otherBox = row.querySelector('.task-other-fields');
        projectBox.style.display = isProject ? '' : 'none';
        otherBox.style.display = isProject ? 'none' : '';
        projectBox.querySelectorAll('input, select, textarea').forEach(function(el) {
            el.disabled = !isProject;
        });
        otherBox.querySelectorAll('input, select, textarea').forEach(function(el) {
            el.disabled = isProject;
        });
        var title = otherBox.querySelector('input[type="text"]');
        if (title) title.required = !isProject;
        var work = projectBox.querySelector('textarea');
        if (work) work.required = isProject;
        var projectSel = projectBox.querySelector('.task-project-select');
        if (projectSel) {
            projectSel.required = isProject;
            if (isProject) fillRowModules(projectSel);
        }
    }

    // --- Duration Helpers for General Task modals ---
    function formatDurationLabel(hours, minutes) {
        var parts = [];
        if (hours > 0) parts.push(hours + (hours === 1 ? ' hr' : ' hrs'));
        if (minutes > 0) parts.push(minutes + ' min');
        return parts.length ? parts.join(' ') : '0 min';
    }

    function formatMinsToHM(totalMins) {
        var h = Math.floor(Math.abs(totalMins) / 60);
        var m = Math.abs(totalMins) % 60;
        return h + 'h ' + m + 'm';
    }

    function setDayDuration(punchMinutes) {
        punchMinutes = Math.max(0, parseInt(punchMinutes, 10) || 0);
        window.currentPunchMinutes = punchMinutes;
        var hiddenEl = document.getElementById('total_day_minutes_hidden');
        var displayEl = document.getElementById('dayDurationDisplay');
        if (hiddenEl) hiddenEl.value = punchMinutes;
        if (displayEl) {
            var hours = Math.floor(punchMinutes / 60);
            var minutes = punchMinutes % 60;
            displayEl.textContent = hours + (hours === 1 ? ' Hour ' : ' Hours ') + minutes + (minutes === 1 ? ' Minute' : ' Minutes');
        }
        recalcTaskDurationMatch();
    }

    function updateAddDuration() {
        var hiddenEl = document.getElementById('total_day_minutes_hidden');
        setDayDuration(hiddenEl ? hiddenEl.value : 0);
    }

    var isDayPunchedOut = true;

    function recalcTaskDurationMatch() {
        var hiddenEl = document.getElementById('total_day_minutes_hidden');
        if (!hiddenEl) return;
        var dayMins = parseInt(hiddenEl.value) || 0;
        var tasksMins = 0;

        document.querySelectorAll('#general-tasks-rows .general-task-item').forEach(function(row, idx) {
            var badge = row.querySelector('.task-row-badge');
            if (badge) badge.textContent = 'Work #' + (idx + 1);
            var hoursSelect = row.querySelector('.task-hours-select');
            var minutesSelect = row.querySelector('.task-minutes-select');
            var h = parseInt(hoursSelect ? hoursSelect.value : 0, 10) || 0;
            var m = parseInt(minutesSelect ? minutesSelect.value : 0, 10) || 0;
            tasksMins += (h * 60) + m;
        });

        var summaryEl = document.getElementById('taskMatchSummary');
        var statusEl = document.getElementById('taskMatchStatus');
        var barEl = document.getElementById('taskDurationMatchBar');
        var submitBtn = document.getElementById('submitGeneralTasksBtn');

        if (summaryEl) {
            summaryEl.textContent = 'Punch: ' + formatMinsToHM(dayMins) + ' | Tasks Total: ' + formatMinsToHM(tasksMins);
        }

        var diff = dayMins - tasksMins;
        if (!isDayPunchedOut && dayMins > 0) {
            if (tasksMins > 0 && tasksMins <= dayMins) {
                if (barEl) {
                    barEl.style.background = '#d1fae5';
                    barEl.style.color = '#065f46';
                    barEl.style.borderColor = '#a7f3d0';
                }
                if (statusEl) statusEl.textContent = 'Valid (up to ' + formatMinsToHM(dayMins) + ' so far) ✓';
                if (submitBtn) submitBtn.disabled = false;
            } else if (tasksMins <= 0) {
                if (barEl) {
                    barEl.style.background = '#fef3c7';
                    barEl.style.color = '#92400e';
                    barEl.style.borderColor = '#fde68a';
                }
                if (statusEl) statusEl.textContent = 'Add up to ' + formatMinsToHM(dayMins) + ' so far';
                if (submitBtn) submitBtn.disabled = true;
            } else {
                if (barEl) {
                    barEl.style.background = '#fee2e2';
                    barEl.style.color = '#991b1b';
                    barEl.style.borderColor = '#fecaca';
                }
                if (statusEl) statusEl.textContent = 'Exceeded by: ' + formatMinsToHM(tasksMins - dayMins);
                if (submitBtn) submitBtn.disabled = true;
            }
        } else if (dayMins > 0 && diff === 0) {
            if (barEl) {
                barEl.style.background = '#d1fae5';
                barEl.style.color = '#065f46';
                barEl.style.borderColor = '#a7f3d0';
            }
            if (statusEl) statusEl.textContent = 'Matched! ✓';
            if (submitBtn) submitBtn.disabled = false;
        } else if (diff > 0) {
            if (barEl) {
                barEl.style.background = '#fef3c7';
                barEl.style.color = '#92400e';
                barEl.style.borderColor = '#fde68a';
            }
            if (statusEl) statusEl.textContent = 'Remaining: ' + formatMinsToHM(diff);
            if (submitBtn) submitBtn.disabled = true;
        } else {
            if (barEl) {
                barEl.style.background = '#fee2e2';
                barEl.style.color = '#991b1b';
                barEl.style.borderColor = '#fecaca';
            }
            if (statusEl) statusEl.textContent = dayMins <= 0 ? 'Punch Out is required' : 'Exceeded by: ' + formatMinsToHM(diff);
            if (submitBtn) submitBtn.disabled = true;
        }
    }

    var generalTaskRowIndex = 1;
    function workRowHtml(idx) {
        var hoursOptions = '';
        for (var h = 0; h <= 16; h++) {
            hoursOptions += '<option value="' + h + '">' + h + 'h</option>';
        }
        var minsOptions = '';
        for (var m = 0; m < 60; m++) {
            minsOptions += '<option value="' + m + '">' + m + 'm</option>';
        }
        var kindOptions = (myProjectList || []).length
            ? '<option value="project" selected>{{ __('Project') }}</option><option value="other">{{ __('Other work') }}</option>'
            : '<option value="other" selected>{{ __('Other work') }}</option>';
        return `
            <div class="general-task-item p-3 rounded-3" style="border:1px solid #e2e8f0; background:#fff;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small text-primary task-row-badge">Work</span>
                    <span class="d-flex align-items-center gap-2">
                        <span class="task-status-badge badge" style="display:none; background:#e0f2fe; color:#0369a1;"></span>
                        <button type="button" class="btn btn-sm btn-danger remove-general-task-row" style="width:28px;height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:6px;" title="{{ __('Remove') }}">
                            <i class="ti ti-trash"></i>
                        </button>
                    </span>
                </div>
                <input type="hidden" name="tasks[${idx}][existing_id]" class="task-existing-id" value="">
                <input type="hidden" name="tasks[${idx}][existing_source]" class="task-existing-source" value="">
                <div class="mb-2">
                    <label class="hrm-modal-label"><i class="ti ti-category"></i> {{ __('Work type') }}</label>
                    <select name="tasks[${idx}][kind]" class="hrm-modal-input task-kind-select" style="cursor:pointer;" onchange="toggleTaskKind(this)">${kindOptions}</select>
                </div>
                <div class="task-project-fields" style="display:none;">
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="hrm-modal-label"><i class="ti ti-building"></i> {{ __('Project') }}</label>
                            <select name="tasks[${idx}][project_id]" class="hrm-modal-input task-project-select" style="cursor:pointer;" disabled onchange="fillRowModules(this)">${projectOptionsHtml()}</select>
                        </div>
                        <div class="col-md-6">
                            <label class="hrm-modal-label"><i class="ti ti-layout-grid"></i> {{ __('Module') }}</label>
                            <select name="tasks[${idx}][module_id]" class="hrm-modal-input task-module-select" style="cursor:pointer;" disabled>
                                <option value="">{{ __('Select project first') }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="hrm-modal-label"><i class="ti ti-file-text"></i> {{ __('Work Done') }}</label>
                        <textarea name="tasks[${idx}][work_done]" class="hrm-modal-textarea" rows="2" disabled placeholder="{{ __('What did you finish on this project?') }}"></textarea>
                    </div>
                </div>
                <div class="task-other-fields">
                    <div class="mb-2">
                        <label class="hrm-modal-label"><i class="ti ti-heading"></i> {{ __('Task Title') }}</label>
                        <input type="text" name="tasks[${idx}][task_title]" class="hrm-modal-input" required placeholder="{{ __('e.g. Meeting, server setup, training') }}">
                    </div>
                    <div class="mb-2">
                        <label class="hrm-modal-label"><i class="ti ti-file-text"></i> {{ __('Task Description (Optional)') }}</label>
                        <textarea name="tasks[${idx}][task_description]" class="hrm-modal-textarea" rows="2" placeholder="{{ __('Provide description of the task...') }}"></textarea>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="hrm-modal-label"><i class="ti ti-clock"></i> {{ __('Hours') }}</label>
                        <select name="tasks[${idx}][hours]" class="hrm-modal-input task-hours-select" style="cursor:pointer;" onchange="recalcTaskDurationMatch()">${hoursOptions}</select>
                    </div>
                    <div class="col-6">
                        <label class="hrm-modal-label"><i class="ti ti-clock"></i> {{ __('Minutes') }}</label>
                        <select name="tasks[${idx}][minutes]" class="hrm-modal-input task-minutes-select" style="cursor:pointer;" onchange="recalcTaskDurationMatch()">${minsOptions}</select>
                    </div>
                </div>
                <div class="mt-2">
                    <label class="hrm-modal-label"><i class="ti ti-paperclip"></i> {{ __('Documents / Screenshots (Optional)') }}</label>
                    <div class="hrm-multi-upload">
                        <input type="file" name="tasks[${idx}][attachments][]" class="d-none hrm-multi-file-store task-attachments-input" accept="image/*,.pdf" multiple>
                        <input type="file" class="d-none hrm-multi-file-picker" accept="image/*,.pdf" multiple>
                        <button type="button" class="hrm-add-doc-btn" onclick="this.previousElementSibling.click()" style="border:1px dashed #2563eb; background:#eff6ff; color:#1d4ed8; border-radius:10px; padding:6px 13px; font-size:0.78rem; font-weight:700; display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                            <i class="ti ti-upload"></i> {{ __('Add Document / Screenshot') }}
                        </button>
                        <div class="hrm-selected-files d-flex flex-wrap gap-2 mt-2"></div>
                    </div>
                    <div class="task-existing-attachments d-flex flex-wrap gap-2 mt-2" data-row-idx="${idx}"></div>
                </div>
            </div>
        `;
    }

    function appendWorkRow() {
        var container = document.getElementById('general-tasks-rows');
        var idx = generalTaskRowIndex++;
        container.insertAdjacentHTML('beforeend', workRowHtml(idx));
        return container.lastElementChild;
    }

    function lockWorkRow(row) {
        row.querySelectorAll('input, select, textarea').forEach(function(el) {
            if (el.type === 'hidden' || el.type === 'file' || !el.name) return;
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = el.name;
            hidden.value = el.value;
            row.appendChild(hidden);
            el.disabled = true;
        });
        row.querySelectorAll('input[type="file"]').forEach(function(el) { el.disabled = true; });
        row.querySelectorAll('.hrm-add-doc-btn').forEach(function(btn) { btn.style.display = 'none'; });
        row.querySelectorAll('.remove-existing-att-btn').forEach(function(btn) { btn.remove(); });
        var removeBtn = row.querySelector('.remove-general-task-row');
        if (removeBtn) removeBtn.remove();
    }

    function fillWorkRow(row, entry) {
        var kindSelect = row.querySelector('.task-kind-select');
        var isProject = entry.source === 'project';
        kindSelect.value = isProject ? 'project' : 'other';
        if (isProject) {
            var projectSelect = row.querySelector('.task-project-select');
            if (entry.project_id && !projectSelect.querySelector('option[value="' + entry.project_id + '"]')) {
                var option = document.createElement('option');
                option.value = entry.project_id;
                option.textContent = entry.project || 'Project';
                projectSelect.appendChild(option);
            }
            projectSelect.value = entry.project_id || '';
        }
        toggleTaskKind(kindSelect);
        if (isProject) {
            fillRowModules(row.querySelector('.task-project-select'), entry.module_id, entry.module);
            row.querySelector('textarea[name$="[work_done]"]').value = entry.work_done || '';
        } else {
            row.querySelector('input[name$="[task_title]"]').value = entry.title || '';
            row.querySelector('textarea[name$="[task_description]"]').value = entry.description || '';
        }
        var mins = parseInt(entry.minutes, 10) || 0;
        row.querySelector('.task-hours-select').value = String(Math.min(16, Math.floor(mins / 60)));
        row.querySelector('.task-minutes-select').value = String(mins % 60);
        row.querySelector('.task-existing-id').value = entry.id || '';
        row.querySelector('.task-existing-source').value = entry.source || '';
        var badge = row.querySelector('.task-status-badge');
        if (badge && entry.status) {
            badge.style.display = '';
            badge.textContent = entry.status.charAt(0).toUpperCase() + entry.status.slice(1);
        }
        var attWrap = row.querySelector('.task-existing-attachments');
        if (attWrap && Array.isArray(entry.attachments) && entry.attachments.length) {
            var rowIdx = attWrap.getAttribute('data-row-idx') || '0';
            var attHtml = '<input type="hidden" name="tasks[' + rowIdx + '][keep_attachments_present]" value="1">';
            entry.attachments.forEach(function(att) {
                attHtml += '<span class="badge d-inline-flex align-items-center gap-1" style="background:#f1f5f9;color:#1e293b;border:1px solid #cbd5e1;padding:4px 8px;border-radius:8px;font-weight:600;">'
                    + '<input type="hidden" name="tasks[' + rowIdx + '][keep_attachments][]" value="' + escapeHtml(att.path) + '">'
                    + '<a href="' + escapeHtml(att.url) + '" target="_blank" style="color:#1e293b;text-decoration:none;">' + escapeHtml(att.name) + '</a>'
                    + '<button type="button" class="remove-existing-att-btn" onclick="this.closest(\'span\').remove()" style="border:none;background:none;color:#dc2626;padding:0 2px;cursor:pointer;font-weight:800;">&times;</button>'
                    + '</span>';
            });
            attWrap.innerHTML = attHtml;
        }
        if (entry.editable === false) lockWorkRow(row);
    }

    function applySavedEntries(entries, addBlankRow) {
        var container = document.getElementById('general-tasks-rows');
        if (!container) return;
        container.innerHTML = '';
        generalTaskRowIndex = 0;
        (entries || []).forEach(function(entry) {
            fillWorkRow(appendWorkRow(), entry);
        });
        if (!(entries || []).length || addBlankRow) {
            var blank = appendWorkRow();
            var kind = blank.querySelector('.task-kind-select');
            if (kind) toggleTaskKind(kind);
        }
        var intro = document.getElementById('newWorkIntro');
        if (intro) intro.style.display = '';
        var btn = document.getElementById('addGeneralTaskRowBtn');
        if (btn) btn.style.display = '';
    }

    var addTaskRowBtn = document.getElementById('addGeneralTaskRowBtn');
    if (addTaskRowBtn) {
        addTaskRowBtn.addEventListener('click', function() {
            var blank = appendWorkRow();
            var kind = blank.querySelector('.task-kind-select');
            if (kind) toggleTaskKind(kind);
            recalcTaskDurationMatch();
            addTaskRowBtn.scrollIntoView({ block: 'nearest' });
        });
    }

    document.addEventListener('click', function(e) {
        var rmBtn = e.target.closest('.remove-general-task-row');
        if (!rmBtn) return;
        var container = document.getElementById('general-tasks-rows');
        rmBtn.closest('.general-task-item').remove();
        if (container && !container.querySelector('.general-task-item')) {
            var blank = appendWorkRow();
            var kind = blank.querySelector('.task-kind-select');
            if (kind) toggleTaskKind(kind);
        }
        recalcTaskDurationMatch();
    });

    async function loadAttendanceDurationForDate(workDate) {
        var hintEl = document.getElementById('attendanceDurationHint');
        if (!workDate) return;

        if (hintEl) hintEl.textContent = 'Checking Punch In / Punch Out duration...';

        try {
            var url = "{{ route('general-daily-tasks.attendance-duration') }}?work_date=" + encodeURIComponent(workDate);
            var res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            var data = await res.json();

            var breakSuffix = (typeof data.break_minutes === 'number' && data.break_minutes > 0)
                ? ' (' + data.break_minutes + ' min break deducted)'
                : '';

            if (data.found && data.punched_out) {
                isDayPunchedOut = true;
                var left = typeof data.remaining_minutes === 'number' ? data.remaining_minutes : data.total_minutes;
                applySavedEntries(data.entries || [], left > 0);
                setDayDuration(data.total_minutes || 0);
                if (hintEl) {
                    if ((data.overtime_minutes || 0) > 0) {
                        hintEl.style.color = '#b91c1c';
                        hintEl.textContent = 'Punch In: ' + data.clock_in + ' • Punch Out: ' + data.clock_out + breakSuffix + ' • Already logged ' + formatMinsToHM(data.logged_minutes) + ' • Exceeded by ' + formatMinsToHM(data.overtime_minutes);
                    } else if (left <= 0) {
                        hintEl.style.color = '#0369a1';
                        hintEl.textContent = 'Punch In: ' + data.clock_in + ' • Punch Out: ' + data.clock_out + breakSuffix + ' • This day is filled. Edit a row if you need to change it.';
                    } else if ((data.logged_minutes || 0) > 0) {
                        hintEl.style.color = '#0369a1';
                        hintEl.textContent = 'Punch In: ' + data.clock_in + ' • Punch Out: ' + data.clock_out + breakSuffix + ' • Already filled ' + formatMinsToHM(data.logged_minutes) + ' • Fill ' + formatMinsToHM(left);
                    } else {
                        hintEl.style.color = '#059669';
                        hintEl.textContent = 'Punch In: ' + data.clock_in + ' • Punch Out: ' + data.clock_out + breakSuffix + ' • Fill ' + formatMinsToHM(left);
                    }
                }
            } else if (data.found && !data.punched_out) {
                isDayPunchedOut = false;
                var elapsed = data.total_minutes || 0;
                var leftSoFar = typeof data.remaining_minutes === 'number' ? data.remaining_minutes : elapsed;
                applySavedEntries(data.entries || [], elapsed > 0 && leftSoFar > 0);
                setDayDuration(elapsed);
                if (hintEl) {
                    hintEl.style.color = '#0369a1';
                    hintEl.textContent = 'Punched In at ' + data.clock_in + ' (Working)' + breakSuffix + ' • You can log up to ' + formatMinsToHM(elapsed) + ' so far.';
                }
            } else {
                isDayPunchedOut = true;
                applySavedEntries(data.entries || [], false);
                setDayDuration(0);
                if (hintEl) {
                    hintEl.style.color = '#64748b';
                    hintEl.textContent = 'No Punch In / Punch Out record found for this date.';
                }
            }
        } catch (e) {
            if (hintEl) hintEl.textContent = '';
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateAddDuration();
        var workDateInput = document.getElementById('general_work_date');
        var genModal = document.getElementById('addGeneralTaskModal');
        if (workDateInput) {
            workDateInput.addEventListener('change', function() {
                loadAttendanceDurationForDate(this.value);
            });
        }
        if (genModal && workDateInput) {
            genModal.addEventListener('shown.bs.modal', function() {
                loadAttendanceDurationForDate(workDateInput.value);
            });
        }
    });

    function updateEditDuration(taskId) {
        var hours   = parseInt(document.getElementById('edit_hours_' + taskId).value) || 0;
        var minutes = parseInt(document.getElementById('edit_minutes_' + taskId).value) || 0;
        var decimal = hours + (minutes / 60);
        document.getElementById('edit_duration_hidden_' + taskId).value = decimal > 0 ? decimal.toFixed(4) : '';
        document.getElementById('edit_duration_display_' + taskId).textContent = decimal > 0 ? '= ' + formatDurationLabel(hours, minutes) : '';
    }

    // Validate Add form: Day Time must match sum of all Tasks Time
    document.getElementById('generalTaskForm').addEventListener('submit', function(e) {
        var dayMins = parseInt(document.getElementById('total_day_minutes_hidden').value) || 0;
        var tasksMins = 0;
        document.querySelectorAll('#general-tasks-rows .general-task-item').forEach(function(row) {
            var hoursSelect = row.querySelector('.task-hours-select');
            var minutesSelect = row.querySelector('.task-minutes-select');
            var h = parseInt(hoursSelect ? hoursSelect.value : 0, 10) || 0;
            var m = parseInt(minutesSelect ? minutesSelect.value : 0, 10) || 0;
            tasksMins += (h * 60) + m;
        });
        if (dayMins <= 0 || (isDayPunchedOut && tasksMins !== dayMins) || (!isDayPunchedOut && (tasksMins <= 0 || tasksMins > dayMins))) {
            e.preventDefault();
            e.stopImmediatePropagation();
            show_toastr('Error', isDayPunchedOut
                ? 'Total tasks duration must match the Total Day Time Duration.'
                : 'Total tasks duration must be between 1 minute and elapsed punch time.', 'error');
        }
    });

    function updateModuleDropdown(selectedModuleId = null) {
        let projectId = document.getElementById('project_id_select').value;
        let moduleSelect = document.getElementById('module_id_select');
        let form = document.getElementById('projectUpdateForm');
        
        moduleSelect.innerHTML = '<option value="">{{ __('Select Module') }}</option>';
        
        if (projectId) {
            form.action = "{{ url('projects') }}/" + projectId + "/updates";
            moduleSelect.disabled = false;
            let modules = projectModules[projectId] || [];
            modules.forEach(function(module) {
                let option = document.createElement('option');
                option.value = module.id;
                option.textContent = module.name;
                if (selectedModuleId && selectedModuleId == module.id) {
                    option.selected = true;
                }
                moduleSelect.appendChild(option);
            });
        } else {
            form.action = "";
            moduleSelect.disabled = true;
        }
    }

    // Reset modals when they are opened to ensure a fresh form every time
    document.addEventListener('DOMContentLoaded', function() {
        let addGeneralModal = document.getElementById('addGeneralTaskModal');
        if (addGeneralModal) {
            addGeneralModal.addEventListener('show.bs.modal', function () {
                applySavedEntries([], true);
                window.currentPunchMinutes = 0;
                setDayDuration(0);
            });
        }

        let addProjectModal = document.getElementById('addProjectUpdateModal');
        if (addProjectModal) {
            addProjectModal.addEventListener('show.bs.modal', function () {
                let form = document.getElementById('projectUpdateForm');
                form.reset();
                form.querySelector('textarea[name="work_done"]').value = '';
                form.querySelector('textarea[name="comment"]').value = '';
                document.getElementById('project_id_select').value = '';
                updateModuleDropdown();
            });
        }
    });

function switchTab(evt, tabId) {
    var i, tabcontent, tablinks;
    tabcontent = document.getElementsByClassName("hrm-tab-content");
    for (i = 0; i < tabcontent.length; i++) {
        tabcontent[i].classList.remove("active");
    }
    tablinks = document.getElementsByClassName("hrm-tab-btn");
    for (i = 0; i < tablinks.length; i++) {
        tablinks[i].classList.remove("active");
    }
    document.getElementById(tabId).classList.add("active");
    evt.currentTarget.classList.add("active");

    let mainBtn = document.getElementById('mainCreateBtn');
    if (mainBtn) {
        mainBtn.setAttribute('data-bs-target', '#addGeneralTaskModal');
    }
}

$(document).ready(function() {
    $('#exportDailyWorkPdfBtn').on('click', function() {
        var baseUrl = $(this).data('base-url');
        var s = $('#filter_start_date').val() || '';
        var e = $('#filter_end_date').val() || '';
        if (baseUrl) {
            $(this).attr('href', baseUrl + '?start_date=' + encodeURIComponent(s) + '&end_date=' + encodeURIComponent(e));
        }
    });

    let hasNewEntries = false;

    $('#projectUpdateForm, #generalTaskForm').on('submit', function(e) {
        e.preventDefault();
        let form = $(this);
        let url = form.attr('action');
        let formData = new FormData(form[0]);
        let submitBtn = form.find('.hrm-modal-btn-submit');
        let originalText = submitBtn.html();
        
        submitBtn.html('<i class="ti ti-loader"></i> {{ __('Submitting...') }}').prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: url,
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                submitBtn.html(originalText).prop('disabled', false);
                hasNewEntries = true;

                if (response.success) {
                    show_toastr('Success', response.success, 'success');
                } else if (response.message) {
                    show_toastr('Success', response.message, 'success');
                } else {
                    show_toastr('Success', '{{ __('Saved successfully.') }}', 'success');
                }

                var modalEl = form.closest('.modal');
                if (modalEl.length && window.bootstrap) {
                    var instance = bootstrap.Modal.getInstance(modalEl[0]) || bootstrap.Modal.getOrCreateInstance(modalEl[0]);
                    instance.hide();
                }
            },
            error: function(xhr) {
                submitBtn.html(originalText).prop('disabled', false);
                let errorMessage = '{{ __('Something went wrong.') }}';
                if (xhr.responseJSON && xhr.responseJSON.errors) {
                    let errors = xhr.responseJSON.errors;
                    for (let key in errors) {
                        errorMessage = errors[key][0];
                        break;
                    }
                } else if (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message)) {
                    errorMessage = xhr.responseJSON.error || xhr.responseJSON.message;
                }
                show_toastr('Error', errorMessage, 'error');
            }
        });
    });

    $('#addProjectUpdateModal, #addGeneralTaskModal').on('hidden.bs.modal', function () {
        if (hasNewEntries) {
            location.reload();
        }
    });
});
</script>
@endsection
