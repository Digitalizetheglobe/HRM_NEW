@extends('layouts.admin')

@section('page-title')
    {{ __('Project Reports') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('Project Reports') }}</li>
@endsection

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
    .hrm-reports-wrap * { font-family: 'Inter', sans-serif; }

    /* Filter Card */
    .hrm-filter-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid #e8edf5;
        padding: 18px 22px;
        box-shadow: 0 2px 10px rgba(0,26,59,0.04);
        margin-bottom: 22px;
    }
    .hrm-preset-bar {
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: 10px;
        padding-bottom: 14px; margin-bottom: 14px;
        border-bottom: 1px solid #f1f5f9;
    }
    .hrm-presets { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .hrm-preset-label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-right: 4px; }
    .hrm-preset-btn {
        border: 1px solid #e2e8f0; background: #f8fafc; color: #475569;
        border-radius: 999px; padding: 5px 12px; font-size: 0.75rem; font-weight: 600;
        cursor: pointer; transition: all 0.15s; text-decoration: none;
    }
    .hrm-preset-btn:hover { background: #e2e8f0; color: #0f172a; }
    .hrm-preset-btn.active { background: #001a3b; color: #fff; border-color: #001a3b; }

    .hrm-filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 12px;
        align-items: end;
    }
    .hrm-filter-field label {
        display: block; font-size: 0.7rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;
        margin-bottom: 5px;
    }
    .hrm-filter-input {
        width: 100%; height: 38px; border-radius: 10px;
        border: 1px solid #cbd5e1; background: #fff;
        padding: 0 12px; font-size: 0.82rem; color: #1e293b;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .hrm-filter-input:focus {
        outline: none; border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
    }
    .hrm-filter-actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .hrm-btn-primary {
        height: 38px; border: none; border-radius: 10px; padding: 0 16px;
        background: linear-gradient(135deg, #001a3b, #1e3a8a); color: #fff;
        font-size: 0.8rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;
        cursor: pointer; transition: all 0.15s; text-decoration: none;
    }
    .hrm-btn-primary:hover { color: #fff; opacity: 0.94; transform: translateY(-1px); }
    .hrm-btn-reset {
        height: 38px; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0 14px;
        background: #f8fafc; color: #475569;
        font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px;
        text-decoration: none; transition: all 0.15s;
    }
    .hrm-btn-reset:hover { background: #e2e8f0; color: #0f172a; }
    .hrm-btn-export {
        height: 34px; border: 1px solid #bbf7d0; border-radius: 10px; padding: 0 14px;
        background: #ecfdf5; color: #065f46;
        font-size: 0.78rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;
        text-decoration: none; transition: all 0.15s;
    }
    .hrm-btn-export:hover { background: #d1fae5; color: #064e3b; }

    /* Searchable Choices dropdowns */
    .hrm-filter-card .choices { margin-bottom: 0; }
    .hrm-filter-card .choices__inner {
        min-height: 38px !important; height: 38px;
        padding: 4px 10px !important;
        border-radius: 10px !important;
        border: 1px solid #cbd5e1 !important;
        background: #fff !important;
        font-size: 0.82rem !important;
        color: #1e293b !important;
        display: flex; align-items: center;
    }
    .hrm-filter-card .choices.is-focused .choices__inner,
    .hrm-filter-card .choices.is-open .choices__inner {
        border-color: #2563eb !important;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.12) !important;
    }
    .hrm-filter-card .choices__list--single { padding: 0 18px 0 2px !important; }
    .hrm-filter-card .choices__list--dropdown {
        border: 1px solid #cbd5e1 !important;
        border-radius: 10px !important;
        box-shadow: 0 10px 26px rgba(15,23,42,0.12) !important;
        z-index: 60 !important;
        margin-top: 4px;
    }
    .hrm-filter-card .choices__list--dropdown .choices__input {
        font-size: 0.8rem !important;
        padding: 7px 10px !important;
        border-bottom: 1px solid #e2e8f0 !important;
        background: #f8fafc !important;
        color: #0f172a !important;
    }
    .hrm-filter-card .choices__list--dropdown .choices__item {
        font-size: 0.8rem !important;
        padding: 7px 11px !important;
        color: #1e293b !important;
    }
    .hrm-filter-card .choices__list--dropdown .choices__item--selectable.is-highlighted {
        background: #eff6ff !important;
        color: #1d4ed8 !important;
    }

    /* Stat Row */
    .hrm-stat-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 1100px) { .hrm-stat-row { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 576px) { .hrm-stat-row { grid-template-columns: 1fr; } }

    .hrm-stat-card {
        background: #fff; border-radius: 16px; border: 1px solid #e8edf5;
        padding: 20px; box-shadow: 0 2px 10px rgba(0,26,59,0.04);
        position: relative; overflow: hidden;
        transition: all 0.25s ease;
    }
    .hrm-stat-card:hover { transform: translateY(-2px); box-shadow: 0 10px 26px rgba(0,26,59,0.09); }
    .hrm-stat-card::after { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; }
    .hrm-stat-blue::after   { background: linear-gradient(90deg, #001a3b, #3B82F6); }
    .hrm-stat-green::after  { background: linear-gradient(90deg, #059669, #34d399); }
    .hrm-stat-red::after    { background: linear-gradient(90deg, #dc2626, #f59e0b); }
    .hrm-stat-purple::after { background: linear-gradient(90deg, #6d28d9, #8b5cf6); }
    .hrm-stat-card-inner { display: flex; align-items: center; gap: 14px; }
    .hrm-stat-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .hrm-stat-icon i { font-size: 1.25rem; }
    .hrm-stat-icon-blue   { background: linear-gradient(135deg, #dbeafe, #bfdbfe); color: #1e40af; }
    .hrm-stat-icon-green  { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #065f46; }
    .hrm-stat-icon-red    { background: linear-gradient(135deg, #fee2e2, #fecaca); color: #991b1b; }
    .hrm-stat-icon-purple { background: linear-gradient(135deg, #ede9fe, #ddd6fe); color: #5b21b6; }
    .hrm-stat-info h3 { font-size: 1.55rem; font-weight: 800; color: #1e293b; margin: 0; line-height: 1.1; }
    .hrm-stat-info p  { font-size: 0.72rem; color: #64748b; font-weight: 700; margin: 4px 0 0; text-transform: uppercase; letter-spacing: 0.04em; }
    .hrm-stat-sub { font-size: 0.71rem; color: #64748b; margin-top: 3px; font-weight: 500; }

    /* Section card */
    .hrm-section-card { background: #fff; border-radius: 16px; border: 1px solid #e8edf5; box-shadow: 0 2px 12px rgba(0,26,59,0.05); margin-bottom: 24px; overflow: hidden; }
    .hrm-section-hdr { padding: 16px 22px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: #fafbfd; }
    .hrm-section-hdr h5 { font-size: 0.94rem; font-weight: 700; color: #1e293b; margin: 0; display: flex; align-items: center; gap: 8px; }
    .hrm-section-hdr h5 i { color: #001a3b; }
    .hrm-count-chip { background: #f1f5f9; color: #475569; border-radius: 8px; padding: 4px 12px; font-size: 0.75rem; font-weight: 700; }

    /* Table */
    .hrm-table { width: 100%; border-collapse: collapse; }
    .hrm-table th { background: #f8fafc; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; padding: 12px 18px; text-align: left; border-bottom: 1px solid #f1f5f9; white-space: nowrap; }
    .hrm-table td { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; font-size: 0.83rem; color: #374151; vertical-align: middle; }
    .hrm-table tr:last-child td { border-bottom: none; }
    .hrm-table tbody tr:hover td { background: #fafbfd; }
    .hrm-table tbody tr { transition: background 0.15s; }

    /* Badges */
    .hrm-badge { display: inline-flex; align-items: center; gap: 4px; border-radius: 20px; padding: 4px 10px; font-size: 0.71rem; font-weight: 700; white-space: nowrap; }
    .hrm-badge-success  { background: #d1fae5; color: #065f46; }
    .hrm-badge-warning  { background: #fef3c7; color: #92400e; }
    .hrm-badge-danger   { background: #fee2e2; color: #991b1b; }
    .hrm-badge-info     { background: #cffafe; color: #0e7490; }
    .hrm-badge-primary  { background: #dbeafe; color: #1d4ed8; }
    .hrm-badge-purple   { background: #ede9fe; color: #5b21b6; }
    .hrm-badge-muted    { background: #f1f5f9; color: #475569; }

    .hrm-project-link { font-weight: 700; color: #001a3b; text-decoration: none; font-size: 0.87rem; display: inline-block; }
    .hrm-project-link:hover { text-decoration: underline; color: #1d4ed8; }
    .hrm-priority-tag { font-size: 0.68rem; font-weight: 700; padding: 1px 7px; border-radius: 6px; margin-left: 6px; vertical-align: middle; }
    .hrm-prio-critical { background: #fee2e2; color: #991b1b; }
    .hrm-prio-high     { background: #fef3c7; color: #92400e; }
    .hrm-prio-medium   { background: #e0e7ff; color: #3730a3; }
    .hrm-prio-low      { background: #f1f5f9; color: #475569; }

    /* Progress bar */
    .hrm-prog-wrap { min-width: 96px; }
    .hrm-prog-top { display: flex; justify-content: space-between; font-size: 0.72rem; font-weight: 700; color: #334155; margin-bottom: 4px; }
    .hrm-prog-bar { height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
    .hrm-prog-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #001a3b, #3b82f6); }

    /* Employee row */
    .hrm-emp-name { font-weight: 700; color: #1e293b; font-size: 0.85rem; }
    .hrm-hours-chip { background: #d1fae5; color: #065f46; border-radius: 8px; padding: 3px 10px; font-size: 0.77rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
    .hrm-pending-chip { background: #fef3c7; color: #92400e; border-radius: 8px; padding: 2px 8px; font-size: 0.71rem; font-weight: 700; display: inline-flex; align-items: center; gap: 3px; white-space: nowrap; margin-left: 4px; }
    .hrm-updates-chip { background: #e0e7ff; color: #3730a3; border-radius: 8px; padding: 3px 10px; font-size: 0.76rem; font-weight: 700; white-space: nowrap; }
    .hrm-date-chip { background: #f1f5f9; color: #475569; border-radius: 8px; padding: 3px 10px; font-size: 0.76rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
    .hrm-action-btn {
        border: 1px solid #cbd5e1; background: #fff; color: #001a3b;
        border-radius: 8px; padding: 5px 11px; font-size: 0.75rem; font-weight: 700;
        text-decoration: none; display: inline-flex; align-items: center; gap: 4px;
        transition: all 0.15s; white-space: nowrap;
    }
    .hrm-action-btn:hover { background: #001a3b; color: #fff; border-color: #001a3b; }

    .hrm-empty-td { text-align: center; padding: 44px 20px; color: #94a3b8; font-size: 0.85rem; }

    /* View Switcher Tabs */
    .hrm-view-tabs {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f1f5f9;
        padding: 5px;
        border-radius: 12px;
        margin-bottom: 18px;
        border: 1px solid #e2e8f0;
    }
    .hrm-view-tab {
        border: none;
        background: transparent;
        color: #475569;
        border-radius: 9px;
        padding: 8px 16px;
        font-size: 0.82rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .hrm-view-tab:hover { color: #0f172a; }
    .hrm-view-tab.active {
        background: #001a3b;
        color: #fff;
        box-shadow: 0 3px 10px rgba(0,26,59,0.18);
    }
    .hrm-view-tab-count {
        border-radius: 999px;
        padding: 1px 8px;
        font-size: 0.71rem;
        font-weight: 700;
        background: rgba(15,23,42,0.08);
        color: inherit;
    }
    .hrm-view-tab.active .hrm-view-tab-count {
        background: rgba(255,255,255,0.2);
        color: #fff;
    }

    .fade-in { animation: fadeIn 0.4s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
</style>

@php
    $totalProjects = $projects->count();
    $healthyProjects = $projects->filter(fn($p) => in_array($p->project_health, ['On Track', 'Completed', 'Ongoing']))->count();
    $attentionProjects = $projects->filter(fn($p) => in_array($p->project_health, ['Delayed', 'Critical', 'At Risk']))->count();
    $hasDateFilter = !empty($startDate) || !empty($endDate);
    $totalLoggedApproved = round((float) $projects->sum('period_approved_hours'), 2);
    $totalLoggedPending = round((float) $projects->sum('period_pending_hours'), 2);
    $totalActualAll = round((float) $projects->sum('actual_hours'), 2);

    $todayStr = \Carbon\Carbon::today()->format('Y-m-d');
    $weekStartStr = \Carbon\Carbon::today()->startOfWeek()->format('Y-m-d');
    $monthStartStr = \Carbon\Carbon::today()->startOfMonth()->format('Y-m-d');
    $last30Str = \Carbon\Carbon::today()->subDays(29)->format('Y-m-d');

    $activePreset = 'custom';
    if (empty($startDate) && empty($endDate)) {
        $activePreset = 'all';
    } elseif ($startDate === $todayStr && $endDate === $todayStr) {
        $activePreset = 'today';
    } elseif ($startDate === $weekStartStr && $endDate === $todayStr) {
        $activePreset = 'week';
    } elseif ($startDate === $monthStartStr && $endDate === $todayStr) {
        $activePreset = 'month';
    } elseif ($startDate === $last30Str && $endDate === $todayStr) {
        $activePreset = 'last30';
    }

    $activeTab = ($activeTab ?? request('tab')) === 'employees' ? 'employees' : 'projects';
    $exportProjectsUrl = route('report.projects', array_merge(request()->query(), ['tab' => 'projects', 'export' => 'csv']));
    $exportEmployeesUrl = route('report.projects', array_merge(request()->query(), ['tab' => 'employees', 'export' => 'csv']));
    $exportUrl = $activeTab === 'employees' ? $exportEmployeesUrl : $exportProjectsUrl;
@endphp

<div class="hrm-reports-wrap fade-in mt-4">
    {{-- Filter Bar --}}
    <div class="hrm-filter-card">
        <div class="hrm-preset-bar">
            <div class="hrm-presets">
                <span class="hrm-preset-label"><i class="ti ti-calendar-event me-1"></i>{{ __('Quick Range') }}:</span>
                <button type="button" class="hrm-preset-btn {{ $activePreset === 'all' ? 'active' : '' }}" onclick="applyDatePreset('', '')">{{ __('All Time') }}</button>
                <button type="button" class="hrm-preset-btn {{ $activePreset === 'today' ? 'active' : '' }}" onclick="applyDatePreset('{{ $todayStr }}', '{{ $todayStr }}')">{{ __('Today') }}</button>
                <button type="button" class="hrm-preset-btn {{ $activePreset === 'week' ? 'active' : '' }}" onclick="applyDatePreset('{{ $weekStartStr }}', '{{ $todayStr }}')">{{ __('This Week') }}</button>
                <button type="button" class="hrm-preset-btn {{ $activePreset === 'month' ? 'active' : '' }}" onclick="applyDatePreset('{{ $monthStartStr }}', '{{ $todayStr }}')">{{ __('This Month') }}</button>
                <button type="button" class="hrm-preset-btn {{ $activePreset === 'last30' ? 'active' : '' }}" onclick="applyDatePreset('{{ $last30Str }}', '{{ $todayStr }}')">{{ __('Last 30 Days') }}</button>
            </div>
            <a href="{{ $exportUrl }}" id="reportExportCsvBtn" class="hrm-btn-export"
               data-projects-url="{{ $exportProjectsUrl }}"
               data-employees-url="{{ $exportEmployeesUrl }}">
                <i class="ti ti-download"></i> {{ __('Export CSV') }}
            </a>
        </div>

        <form method="GET" action="{{ route('report.projects') }}" id="projectReportFilterForm">
            <input type="hidden" name="tab" id="filter_active_tab" value="{{ $activeTab }}">
            <div class="hrm-filter-grid">
                <div class="hrm-filter-field">
                    <label for="filter_start_date">{{ __('From Date') }}</label>
                    <input type="date" id="filter_start_date" name="start_date" class="hrm-filter-input" value="{{ $startDate }}">
                </div>
                <div class="hrm-filter-field">
                    <label for="filter_end_date">{{ __('To Date') }}</label>
                    <input type="date" id="filter_end_date" name="end_date" class="hrm-filter-input" value="{{ $endDate }}">
                </div>
                <div class="hrm-filter-field">
                    <label for="filter_project_id">{{ __('Project') }}</label>
                    <select id="filter_project_id" name="project_id" class="hrm-filter-input hrm-searchable-select">
                        <option value="">{{ __('All Projects') }}</option>
                        @foreach($allProjectsList as $projOpt)
                            <option value="{{ $projOpt->id }}" {{ (string)$selectedProjectId === (string)$projOpt->id ? 'selected' : '' }}>
                                {{ $projOpt->project_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="hrm-filter-field">
                    <label for="filter_health">{{ __('Health') }}</label>
                    <select id="filter_health" name="health" class="hrm-filter-input hrm-searchable-select">
                        <option value="">{{ __('All Health') }}</option>
                        @foreach(['On Track', 'Ongoing', 'Completed', 'At Risk', 'Delayed', 'Critical'] as $healthOpt)
                            <option value="{{ $healthOpt }}" {{ $selectedHealth === $healthOpt ? 'selected' : '' }}>{{ $healthOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="hrm-filter-field">
                    <label for="filter_lead_id">{{ __('Team Lead') }}</label>
                    <select id="filter_lead_id" name="lead_id" class="hrm-filter-input hrm-searchable-select">
                        <option value="">{{ __('All Team Leads') }}</option>
                        @foreach($teamLeads as $lead)
                            <option value="{{ $lead->id }}" {{ (string)$selectedLeadId === (string)$lead->id ? 'selected' : '' }}>
                                {{ $lead->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="hrm-filter-actions">
                    <button type="submit" class="hrm-btn-primary">
                        <i class="ti ti-filter"></i> {{ __('Apply') }}
                    </button>
                    <a href="{{ route('report.projects') }}" class="hrm-btn-reset">
                        <i class="ti ti-refresh"></i> {{ __('Reset') }}
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Stat Cards --}}
    <div class="hrm-stat-row">
        <div class="hrm-stat-card hrm-stat-blue">
            <div class="hrm-stat-card-inner">
                <div class="hrm-stat-icon hrm-stat-icon-blue"><i class="ti ti-clipboard-list"></i></div>
                <div class="hrm-stat-info">
                    <h3>{{ $totalProjects }}</h3>
                    <p>{{ __('Total Projects') }}</p>
                    <div class="hrm-stat-sub">{{ $employees->count() }} {{ __('active contributors') }}</div>
                </div>
            </div>
        </div>

        <div class="hrm-stat-card hrm-stat-green">
            <div class="hrm-stat-card-inner">
                <div class="hrm-stat-icon hrm-stat-icon-green"><i class="ti ti-circle-check"></i></div>
                <div class="hrm-stat-info">
                    <h3>{{ $healthyProjects }}</h3>
                    <p>{{ __('On Track / Ongoing') }}</p>
                    <div class="hrm-stat-sub">{{ $projects->filter(fn($p) => $p->project_health === 'Completed')->count() }} {{ __('completed') }}</div>
                </div>
            </div>
        </div>

        <div class="hrm-stat-card hrm-stat-red">
            <div class="hrm-stat-card-inner">
                <div class="hrm-stat-icon hrm-stat-icon-red"><i class="ti ti-alert-triangle"></i></div>
                <div class="hrm-stat-info">
                    <h3>{{ $attentionProjects }}</h3>
                    <p>{{ __('Delayed / At Risk') }}</p>
                    <div class="hrm-stat-sub">{{ $projects->filter(fn($p) => $p->project_health === 'Critical')->count() }} {{ __('critical') }}</div>
                </div>
            </div>
        </div>

        <div class="hrm-stat-card hrm-stat-purple">
            <div class="hrm-stat-card-inner">
                <div class="hrm-stat-icon hrm-stat-icon-purple"><i class="ti ti-clock"></i></div>
                <div class="hrm-stat-info">
                    <h3>{{ number_format($hasDateFilter ? $totalLoggedApproved : ($totalActualAll > 0 ? $totalActualAll : $totalLoggedApproved), 2) }}h</h3>
                    <p>{{ $hasDateFilter ? __('Hours In Range') : __('Total Actual Hours') }}</p>
                    <div class="hrm-stat-sub">
                        @if($totalLoggedPending > 0)
                            +{{ number_format($totalLoggedPending, 2) }}h {{ __('pending approval') }}
                        @else
                            {{ __('All updates approved') }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- View Switcher --}}
    <div class="hrm-view-tabs" role="tablist">
        <button type="button" id="tabBtnProjects" class="hrm-view-tab {{ $activeTab === 'projects' ? 'active' : '' }}" onclick="switchReportTab('projects')">
            <i class="ti ti-clipboard-list"></i>
            <span>{{ __('Projects Overview') }}</span>
            <span class="hrm-view-tab-count">{{ $totalProjects }}</span>
        </button>
        <button type="button" id="tabBtnEmployees" class="hrm-view-tab {{ $activeTab === 'employees' ? 'active' : '' }}" onclick="switchReportTab('employees')">
            <i class="ti ti-users"></i>
            <span>{{ __('Employee Overview') }}</span>
            <span class="hrm-view-tab-count">{{ $employees->count() }}</span>
        </button>
    </div>

    {{-- Projects Overview Table --}}
    <div class="hrm-section-card" id="panelProjectsOverview" style="{{ $activeTab === 'projects' ? '' : 'display:none;' }}">
        <div class="hrm-section-hdr">
            <h5><i class="ti ti-clipboard-list"></i> {{ __('All Projects Overview') }}</h5>
            <div class="d-flex align-items-center gap-2">
                @if($hasDateFilter)
                    <span class="hrm-badge hrm-badge-primary">
                        <i class="ti ti-calendar"></i>
                        {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d M Y') : '...' }}
                        —
                        {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d M Y') : '...' }}
                    </span>
                @endif
                <span class="hrm-count-chip">{{ $totalProjects }} {{ __('Projects') }}</span>
            </div>
        </div>
        <div style="overflow-x:auto;">
            <table class="hrm-table" id="pc-dt-simple">
                <thead>
                    <tr>
                        <th>{{ __('Project') }}</th>
                        <th>{{ __('Client') }}</th>
                        <th>{{ __('Team Lead') }}</th>
                        <th>{{ __('Timeline') }}</th>
                        <th>{{ __('Modules') }}</th>
                        <th>{{ __('Progress') }}</th>
                        <th>{{ __('Health') }}</th>
                        <th>{{ $hasDateFilter ? __('Hours (Range)') : __('Actual Hours') }}</th>
                        <th>{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($projects as $project)
                    @php
                        $prioClass = match($project->project_priority) {
                            'Critical' => 'hrm-prio-critical',
                            'High'     => 'hrm-prio-high',
                            'Medium'   => 'hrm-prio-medium',
                            default    => 'hrm-prio-low',
                        };
                        $healthBadge = match($project->project_health) {
                            'Critical'  => 'hrm-badge-danger',
                            'Delayed', 'At Risk' => 'hrm-badge-warning',
                            'Completed' => 'hrm-badge-primary',
                            default     => 'hrm-badge-success',
                        };
                        $healthIcon = match($project->project_health) {
                            'Critical'  => 'alert-triangle',
                            'Delayed', 'At Risk' => 'clock',
                            'Completed', 'On Track' => 'circle-check',
                            default     => 'progress',
                        };
                        $hasValidStart = !empty($project->project_startdate) && !str_starts_with($project->project_startdate, '0000');
                        $hasValidEnd = !empty($project->project_enddate) && !str_starts_with($project->project_enddate, '0000');
                        $progressVal = max(0, min(100, (int) ($project->project_progress ?? 0)));
                        $displayHours = $hasDateFilter ? $project->period_approved_hours : ((float) $project->actual_hours ?: $project->period_approved_hours);
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('projects.show', $project->id) }}" class="hrm-project-link">
                                {{ $project->project_name }}
                            </a>
                            @if(!empty($project->project_priority))
                                <span class="hrm-priority-tag {{ $prioClass }}">{{ $project->project_priority }}</span>
                            @endif
                        </td>
                        <td style="color:#475569;">{{ $project->client_name ?: '—' }}</td>
                        <td>
                            @if($project->lead_name)
                                <span class="hrm-badge hrm-badge-purple"><i class="ti ti-crown"></i> {{ $project->lead_name }}</span>
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>
                        <td style="white-space:nowrap; font-size:0.78rem; color:#475569;">
                            @if($hasValidStart || $hasValidEnd)
                                {{ $hasValidStart ? \Carbon\Carbon::parse($project->project_startdate)->format('d M Y') : '—' }}
                                <span style="color:#94a3b8;">→</span>
                                {{ $hasValidEnd ? \Carbon\Carbon::parse($project->project_enddate)->format('d M Y') : 'Ongoing' }}
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="hrm-updates-chip">{{ $project->modules->count() }}</span>
                        </td>
                        <td>
                            <div class="hrm-prog-wrap">
                                <div class="hrm-prog-top">
                                    <span>{{ $progressVal }}%</span>
                                </div>
                                <div class="hrm-prog-bar">
                                    <div class="hrm-prog-fill" style="width: {{ $progressVal }}%;"></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="hrm-badge {{ $healthBadge }}">
                                <i class="ti ti-{{ $healthIcon }}"></i>
                                {{ $project->project_health }}
                            </span>
                        </td>
                        <td>
                            <span class="hrm-hours-chip">
                                <i class="ti ti-clock-play"></i>
                                {{ $displayHours > 0 ? number_format($displayHours, 2) . 'h' : '—' }}
                            </span>
                            @if($project->period_pending_hours > 0)
                                <span class="hrm-pending-chip" title="{{ __('Pending approval') }}">
                                    +{{ number_format($project->period_pending_hours, 2) }}h
                                </span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('projects.show', $project->id) }}" class="hrm-action-btn">
                                <i class="ti ti-eye"></i> {{ __('View') }}
                            </a>
                        </td>
                    </tr>
                    @endforeach
                    @if($projects->count() == 0)
                    <tr><td colspan="9" class="hrm-empty-td">{{ __('No projects match the selected filters.') }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    {{-- Employee Productivity --}}
    <div class="hrm-section-card" id="panelEmployeeOverview" style="{{ $activeTab === 'employees' ? '' : 'display:none;' }}">
        <div class="hrm-section-hdr">
            <h5><i class="ti ti-users"></i> {{ __('Employee Productivity & Workload') }}</h5>
            <span class="hrm-count-chip">{{ $employees->count() }} {{ __('Employees') }}</span>
        </div>
        <div style="overflow-x:auto;">
            <table class="hrm-table" id="pc-dt-simple-2">
                <thead>
                    <tr>
                        <th>{{ __('Employee') }}</th>
                        <th>{{ __('Projects Worked') }}</th>
                        <th>{{ __('Updates') }}</th>
                        <th>{{ __('Hours Logged') }}</th>
                        <th>{{ __('Latest Update') }}</th>
                        <th>{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($employees as $employee)
                    @php
                        $approvedUpdates = $employee->dailyUpdates->where('status', 'approved');
                        $pendingUpdates = $employee->dailyUpdates->where('status', 'pending');
                        $approvedHours = round((float) $approvedUpdates->sum('hours_worked'), 2);
                        $pendingHours = round((float) $pendingUpdates->sum('hours_worked'), 2);
                        $workedProjects = $employee->dailyUpdates->pluck('project.project_name')->filter()->unique()->values();
                        $latestUpdate = $employee->dailyUpdates->sortByDesc('work_date')->first();
                        $dailyReportParams = array_filter([
                            'employee_id' => $employee->id,
                            'start_date'  => $startDate ?: ($latestUpdate ? $latestUpdate->work_date : null),
                            'end_date'    => $endDate ?: ($latestUpdate ? $latestUpdate->work_date : null),
                        ]);
                    @endphp
                    <tr>
                        <td>
                            <span class="hrm-emp-name">{{ $employee->name }}</span>
                        </td>
                        <td>
                            @if($workedProjects->count() > 0)
                                <span class="hrm-badge hrm-badge-muted" title="{{ $workedProjects->implode(', ') }}">
                                    {{ $workedProjects->count() }} {{ \Illuminate\Support\Str::plural('project', $workedProjects->count()) }}
                                </span>
                                <span style="font-size:0.75rem; color:#64748b; margin-left:4px;">
                                    {{ \Illuminate\Support\Str::limit($workedProjects->implode(', '), 36) }}
                                </span>
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="hrm-updates-chip">{{ $approvedUpdates->count() }} {{ __('approved') }}</span>
                            @if($pendingUpdates->count() > 0)
                                <span class="hrm-pending-chip">{{ $pendingUpdates->count() }} {{ __('pending') }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="hrm-hours-chip">
                                <i class="ti ti-clock"></i>
                                {{ number_format($approvedHours, 2) }}h
                            </span>
                            @if($pendingHours > 0)
                                <span class="hrm-pending-chip">+{{ number_format($pendingHours, 2) }}h</span>
                            @endif
                        </td>
                        <td>
                            @if($latestUpdate)
                                <span class="hrm-date-chip">
                                    <i class="ti ti-calendar"></i>
                                    {{ \Carbon\Carbon::parse($latestUpdate->work_date)->format('d M Y') }}
                                </span>
                            @else
                                <span style="color:#94a3b8; font-size:0.82rem;">{{ __('No updates') }}</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('report.employee_daily', $dailyReportParams) }}" class="hrm-action-btn">
                                <i class="ti ti-file-analytics"></i> {{ __('Daily Report') }}
                            </a>
                        </td>
                    </tr>
                    @endforeach
                    @if($employees->count() == 0)
                    <tr><td colspan="6" class="hrm-empty-td">{{ __('No employee productivity data for the selected filters.') }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (window.Choices) {
            document.querySelectorAll('.hrm-searchable-select').forEach(function(el) {
                if (el.dataset.choicesReady) return;
                new Choices(el, {
                    searchEnabled: true,
                    searchPlaceholderValue: '{{ __("Search...") }}',
                    itemSelectText: '',
                    shouldSort: false,
                    position: 'bottom'
                });
                el.dataset.choicesReady = '1';
            });
        }
    });

    function applyDatePreset(start, end) {
        document.getElementById('filter_start_date').value = start;
        document.getElementById('filter_end_date').value = end;
        document.getElementById('projectReportFilterForm').submit();
    }

    function switchReportTab(tab) {
        var isEmp = tab === 'employees';
        document.getElementById('panelProjectsOverview').style.display = isEmp ? 'none' : '';
        document.getElementById('panelEmployeeOverview').style.display = isEmp ? '' : 'none';
        document.getElementById('tabBtnProjects').classList.toggle('active', !isEmp);
        document.getElementById('tabBtnEmployees').classList.toggle('active', isEmp);
        var tabInput = document.getElementById('filter_active_tab');
        if (tabInput) tabInput.value = tab;

        var exportBtn = document.getElementById('reportExportCsvBtn');
        if (exportBtn) {
            exportBtn.href = isEmp ? exportBtn.dataset.employeesUrl : exportBtn.dataset.projectsUrl;
        }

        if (window.history && window.history.replaceState) {
            var url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url.toString());
        }
    }
</script>
@endsection
