@extends('layouts.admin')

@section('page-title')
    {{ __('Project List') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('Project List') }}</li>
@endsection

@section('action-button')
    @if(Auth::user()->type != 'hr')
        @if(Auth::user()->can('Create Employee') || Auth::user()->isTester() || Auth::user()->type == 'company')
            <a href="#" data-url="{{ route('projects.create') }}" data-ajax-popup="true"
                data-title="{{ __('Add New Project') }}" data-size="lg"
                class="btn btn-sm btn-primary" data-bs-toggle="tooltip" title="{{ __('New Project') }}">
                <i class="ti ti-plus"></i>
            </a>
        @endif
    @endif
@endsection

@section('content')
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
    .hrm-projects-wrap * { font-family: 'Inter', sans-serif; }

    /* Stat Cards */
    .hrm-stat-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 1100px) { .hrm-stat-row { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 576px) { .hrm-stat-row { grid-template-columns: 1fr; } }

    .hrm-stat-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid #e8edf5;
        padding: 18px 20px;
        box-shadow: 0 2px 10px rgba(0,26,59,0.04);
        display: flex;
        align-items: center;
        gap: 14px;
        position: relative;
        overflow: hidden;
        transition: all 0.25s ease;
    }
    .hrm-stat-card::after { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; }
    .hrm-stat-blue::after   { background: linear-gradient(90deg, #001a3b, #3B82F6); }
    .hrm-stat-yellow::after { background: linear-gradient(90deg, #d97706, #fbbf24); }
    .hrm-stat-red::after    { background: linear-gradient(90deg, #dc2626, #f87171); }
    .hrm-stat-green::after  { background: linear-gradient(90deg, #059669, #34d399); }
    .hrm-stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,26,59,0.09); }
    .hrm-stat-icon {
        width: 46px; height: 46px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
    }
    .hrm-stat-icon i { font-size: 1.25rem; }
    .hrm-stat-icon-blue   { background: linear-gradient(135deg, #dbeafe, #bfdbfe); color: #1e40af; }
    .hrm-stat-icon-green  { background: linear-gradient(135deg, #d1fae5, #a7f3d0); color: #065f46; }
    .hrm-stat-icon-yellow { background: linear-gradient(135deg, #fef3c7, #fde68a); color: #92400e; }
    .hrm-stat-icon-red    { background: linear-gradient(135deg, #fee2e2, #fecaca); color: #991b1b; }
    .hrm-stat-info h3 { font-size: 1.55rem; font-weight: 800; color: #1e293b; margin: 0; line-height: 1.1; }
    .hrm-stat-info p  { font-size: 0.72rem; color: #64748b; margin: 4px 0 0; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; }

    /* Filter Bar */
    .hrm-filter-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid #e8edf5;
        padding: 16px 20px;
        box-shadow: 0 2px 10px rgba(0,26,59,0.04);
        margin-bottom: 20px;
    }
    .hrm-filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 12px;
        align-items: end;
    }
    .hrm-filter-field label {
        display: block; font-size: 0.69rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;
        margin-bottom: 5px;
    }
    .hrm-filter-input {
        width: 100%; height: 37px; border-radius: 10px;
        border: 1px solid #cbd5e1; background: #fff;
        padding: 0 11px; font-size: 0.81rem; color: #1e293b;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .hrm-filter-input:focus {
        outline: none; border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.12);
    }
    .hrm-filter-actions { display: flex; gap: 8px; align-items: center; }
    .hrm-btn-apply {
        height: 37px; border: none; border-radius: 10px; padding: 0 15px;
        background: linear-gradient(135deg, #001a3b, #1e3a8a); color: #fff;
        font-size: 0.79rem; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;
        cursor: pointer; transition: all 0.15s;
    }
    .hrm-btn-apply:hover { opacity: 0.94; transform: translateY(-1px); }
    .hrm-btn-reset {
        height: 37px; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0 13px;
        background: #f8fafc; color: #475569;
        font-size: 0.79rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px;
        text-decoration: none; transition: all 0.15s;
    }
    .hrm-btn-reset:hover { background: #e2e8f0; color: #0f172a; }

    /* Searchable Choices dropdowns */
    .hrm-filter-card .choices { margin-bottom: 0; }
    .hrm-filter-card .choices__inner {
        min-height: 37px !important; height: 37px;
        padding: 4px 10px !important;
        border-radius: 10px !important;
        border: 1px solid #cbd5e1 !important;
        background: #fff !important;
        font-size: 0.81rem !important;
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

    /* Main card */
    .hrm-main-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid #e8edf5;
        box-shadow: 0 2px 12px rgba(0,26,59,0.05);
        overflow: hidden;
    }
    .hrm-card-header-bar {
        padding: 16px 22px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        background: #fafbfd;
    }
    .hrm-card-header-bar h5 {
        font-size: 0.95rem; font-weight: 700; color: #1e293b;
        margin: 0; display: flex; align-items: center; gap: 8px;
    }
    .hrm-count-pill {
        background: #e2e8f0; color: #334155;
        border-radius: 999px; padding: 2px 10px;
        font-size: 0.72rem; font-weight: 700;
    }

    /* Table */
    .hrm-table { width: 100%; border-collapse: collapse; }
    .hrm-table th {
        background: #f8fafc; color: #64748b; font-size: 0.7rem;
        font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
        padding: 12px 18px; text-align: left; border-bottom: 1px solid #f1f5f9;
        white-space: nowrap;
    }
    .hrm-table td {
        padding: 14px 18px; border-bottom: 1px solid #f1f5f9;
        font-size: 0.83rem; color: #374151; vertical-align: middle;
    }
    .hrm-table tr:last-child td { border-bottom: none; }
    .hrm-table tbody tr:hover td { background: #fafbfd; }
    .hrm-table tbody tr { transition: background 0.15s; }

    /* Project Cell */
    .hrm-project-name {
        font-weight: 700; color: #0f172a; font-size: 0.88rem;
        text-decoration: none; display: inline-block; line-height: 1.3;
    }
    .hrm-project-name:hover { color: #1d4ed8; text-decoration: underline; }
    .hrm-project-sub {
        font-size: 0.75rem; color: #64748b; margin-top: 3px;
        display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
    }
    .hrm-lead-chip {
        display: inline-flex; align-items: center; gap: 3px;
        background: #ede9fe; color: #5b21b6;
        border-radius: 6px; padding: 1px 7px; font-size: 0.69rem; font-weight: 700;
    }

    /* Badges */
    .hrm-type-badges { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; max-width: 170px; }
    .hrm-type-badge {
        display: inline-flex; align-items: center;
        background: #f1f5f9; color: #475569; border-radius: 6px;
        padding: 2px 8px; font-size: 0.71rem; font-weight: 600;
        line-height: 1.35; white-space: nowrap;
    }

    /* Timeline & Health */
    .hrm-timeline { font-size: 0.78rem; color: #334155; font-weight: 600; white-space: nowrap; }
    .hrm-health-pill {
        display: inline-flex; align-items: center; gap: 4px;
        border-radius: 999px; padding: 2px 8px; font-size: 0.69rem; font-weight: 700;
        margin-top: 4px;
    }
    .hrm-health-success { background: #d1fae5; color: #065f46; }
    .hrm-health-warning { background: #fef3c7; color: #92400e; }
    .hrm-health-danger  { background: #fee2e2; color: #991b1b; }
    .hrm-health-primary { background: #dbeafe; color: #1d4ed8; }

    /* Tech tags */
    .hrm-tech-wrap { display: flex; flex-wrap: wrap; gap: 4px; max-width: 210px; }
    .hrm-tech-badge {
        display: inline-flex; align-items: center;
        background: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe;
        border-radius: 6px; padding: 2px 7px; font-size: 0.7rem; font-weight: 600;
        white-space: nowrap;
    }
    .hrm-more-badge {
        display: inline-flex; align-items: center;
        background: #f1f5f9; color: #475569; border-radius: 6px;
        padding: 2px 7px; font-size: 0.7rem; font-weight: 700;
        cursor: default;
    }

    /* Compact Team Avatars */
    .hrm-team-stack { display: flex; align-items: center; }
    .hrm-avatar-circle {
        width: 30px; height: 30px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.68rem; font-weight: 800; color: #fff;
        border: 2px solid #fff; margin-left: -7px;
        box-shadow: 0 1px 3px rgba(15,23,42,0.12);
        cursor: default; flex-shrink: 0;
    }
    .hrm-avatar-circle:first-child { margin-left: 0; }
    .hrm-avatar-more {
        background: #e2e8f0; color: #334155;
        font-size: 0.68rem; font-weight: 800;
    }
    .hrm-team-meta {
        font-size: 0.72rem; color: #64748b; font-weight: 600;
        margin-left: 8px; white-space: nowrap;
    }
    .hrm-sr-only {
        position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
        overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0;
    }

    /* Action buttons */
    .hrm-icon-btn {
        width: 32px; height: 32px;
        border-radius: 9px; border: none; cursor: pointer;
        display: inline-flex; align-items: center; justify-content: center;
        text-decoration: none; transition: all 0.18s ease;
        font-size: 0.92rem;
    }
    .hrm-icon-btn-green { background: #ecfdf5; color: #059669; border: 1px solid #d1fae5; }
    .hrm-icon-btn-green:hover { background: #059669; color: #fff; border-color: #059669; }
    .hrm-icon-btn-blue  { background: #eff6ff; color: #2563eb; border: 1px solid #dbeafe; }
    .hrm-icon-btn-blue:hover  { background: #2563eb; color: #fff; border-color: #2563eb; }
    .hrm-icon-btn-red   { background: #fef2f2; color: #dc2626; border: 1px solid #fee2e2; }
    .hrm-icon-btn-red:hover   { background: #dc2626; color: #fff; border-color: #dc2626; }

    /* Empty */
    .hrm-empty-row td { text-align: center; padding: 60px 20px; }
    .hrm-empty-icon-wrap { width: 76px; height: 76px; background: linear-gradient(135deg, #e8f0fe, #c7d8f8); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px; }
    .hrm-empty-icon-wrap i { font-size: 1.9rem; color: #001a3b; }

    .fade-in { animation: fadeIn 0.4s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }
</style>

@php
    $statsSource = $allProjects ?? $projects;
    $totalProjects = $statsSource->count();
    $filteredCount = $projects->count();
    $inProgress = $statsSource->filter(fn($p) => in_array($p->status, ['assigned', 'in_progress']))->count();
    $completed = $statsSource->filter(fn($p) => $p->status == 'completed')->count();
    $delayed = $statsSource->filter(fn($p) => $p->project_health === 'Delayed')->count();
    $hasActiveFilters = !empty($selectedHealth) || !empty($selectedType) || !empty($selectedLeadId) || !empty($selectedEmployeeId) || !empty($startDate) || !empty($endDate);
    $avatarPalette = ['#1e3a8a', '#0f766e', '#6d28d9', '#b45309', '#be123c', '#0369a1'];
@endphp

<div class="hrm-projects-wrap fade-in">

    {{-- Stat Cards --}}
    <div class="hrm-stat-row">
        <a href="{{ route('projects.index') }}" class="hrm-stat-card hrm-stat-blue" style="text-decoration:none;">
            <div class="hrm-stat-icon hrm-stat-icon-blue"><i class="ti ti-clipboard-list"></i></div>
            <div class="hrm-stat-info">
                <h3>{{ $totalProjects }}</h3>
                <p>{{ __('Total Projects') }}</p>
            </div>
        </a>
        <a href="{{ route('projects.index', ['health' => 'Ongoing']) }}" class="hrm-stat-card hrm-stat-yellow" style="text-decoration:none;">
            <div class="hrm-stat-icon hrm-stat-icon-yellow"><i class="ti ti-loader"></i></div>
            <div class="hrm-stat-info">
                <h3>{{ $inProgress }}</h3>
                <p>{{ __('In Progress') }}</p>
            </div>
        </a>
        <a href="{{ route('projects.index', ['health' => 'Delayed']) }}" class="hrm-stat-card hrm-stat-red" style="text-decoration:none;">
            <div class="hrm-stat-icon hrm-stat-icon-red"><i class="ti ti-alert-triangle"></i></div>
            <div class="hrm-stat-info">
                <h3>{{ $delayed }}</h3>
                <p>{{ __('Delayed Projects') }}</p>
            </div>
        </a>
        <a href="{{ route('projects.index', ['health' => 'Completed']) }}" class="hrm-stat-card hrm-stat-green" style="text-decoration:none;">
            <div class="hrm-stat-icon hrm-stat-icon-green"><i class="ti ti-circle-check"></i></div>
            <div class="hrm-stat-info">
                <h3>{{ $completed }}</h3>
                <p>{{ __('Completed Projects') }}</p>
            </div>
        </a>
    </div>

    {{-- Filter Bar --}}
    <div class="hrm-filter-card">
        <form method="GET" action="{{ route('projects.index') }}">
            <div class="hrm-filter-grid">
                <div class="hrm-filter-field">
                    <label for="proj_health">{{ __('Health') }}</label>
                    <select id="proj_health" name="health" class="hrm-filter-input hrm-searchable-select">
                        <option value="">{{ __('All Health') }}</option>
                        @foreach(['On Track', 'Ongoing', 'Delayed', 'At Risk', 'Critical', 'Completed'] as $hOpt)
                            <option value="{{ $hOpt }}" {{ ($selectedHealth ?? '') === $hOpt ? 'selected' : '' }}>{{ $hOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="hrm-filter-field">
                    <label for="proj_type">{{ __('Type') }}</label>
                    <select id="proj_type" name="type" class="hrm-filter-input hrm-searchable-select">
                        <option value="">{{ __('All Types') }}</option>
                        @foreach(($allTypes ?? []) as $tOpt)
                            <option value="{{ $tOpt }}" {{ ($selectedType ?? '') === $tOpt ? 'selected' : '' }}>{{ $tOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="hrm-filter-field">
                    <label for="proj_lead">{{ __('Team Lead') }}</label>
                    <select id="proj_lead" name="lead_id" class="hrm-filter-input hrm-searchable-select">
                        <option value="">{{ __('All Team Leads') }}</option>
                        @foreach(($teamLeads ?? collect()) as $lead)
                            <option value="{{ $lead->id }}" {{ (string)($selectedLeadId ?? '') === (string)$lead->id ? 'selected' : '' }}>
                                {{ $lead->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="hrm-filter-field">
                    <label for="proj_emp">{{ __('Team Member') }}</label>
                    <select id="proj_emp" name="employee_id" class="hrm-filter-input hrm-searchable-select">
                        <option value="">{{ __('All Members') }}</option>
                        @foreach(($employees ?? collect()) as $empOpt)
                            <option value="{{ $empOpt->id }}" {{ (string)($selectedEmployeeId ?? '') === (string)$empOpt->id ? 'selected' : '' }}>
                                {{ $empOpt->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="hrm-filter-field">
                    <label for="proj_start">{{ __('Start From') }}</label>
                    <input type="date" id="proj_start" name="start_date" class="hrm-filter-input" value="{{ $startDate ?? '' }}">
                </div>
                <div class="hrm-filter-field">
                    <label for="proj_end">{{ __('Deadline Till') }}</label>
                    <input type="date" id="proj_end" name="end_date" class="hrm-filter-input" value="{{ $endDate ?? '' }}">
                </div>
                <div class="hrm-filter-actions">
                    <button type="submit" class="hrm-btn-apply">
                        <i class="ti ti-filter"></i> {{ __('Apply') }}
                    </button>
                    <a href="{{ route('projects.index') }}" class="hrm-btn-reset">
                        <i class="ti ti-refresh"></i> {{ __('Reset') }}
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Main Table Card --}}
    <div class="hrm-main-card">
        <div class="hrm-card-header-bar">
            <h5>
                <i class="ti ti-clipboard-list" style="color:#001a3b;"></i>
                {{ __('All Projects') }}
                <span class="hrm-count-pill">{{ $filteredCount }}{{ $hasActiveFilters ? ' / ' . $totalProjects : '' }}</span>
            </h5>
        </div>
        <div style="overflow-x: auto;">
            <table class="hrm-table" id="pc-dt-simple">
                <thead>
                    <tr>
                        <th>{{ __('Project & Client') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Timeline') }}</th>
                        <th>{{ __('Technology') }}</th>
                        @if(Auth::user()->type != 'employee' || Auth::user()->isTester())
                        <th>{{ __('Team') }}</th>
                        @endif
                        @if(Auth::user()->type != 'hr' && (Gate::check('Edit Meeting') || Gate::check('Delete Meeting') || Auth::user()->isTester()))
                        <th style="text-align:center;">{{ __('Actions') }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projects as $project)
                    @php
                        $isValidStart = !empty($project->project_startdate) && !str_starts_with($project->project_startdate, '0000') && !str_starts_with($project->project_startdate, '-0001');
                        $isValidEnd = !empty($project->project_enddate) && !str_starts_with($project->project_enddate, '0000') && !str_starts_with($project->project_enddate, '-0001');
                        $healthClass = match($project->project_health) {
                            'Critical' => 'hrm-health-danger',
                            'Delayed', 'At Risk' => 'hrm-health-warning',
                            'Completed' => 'hrm-health-primary',
                            default => 'hrm-health-success',
                        };
                        $leadEmp = $project->project_lead && isset($teamLeads[$project->project_lead]) ? $teamLeads[$project->project_lead] : null;
                        $leadName = $leadEmp ? $leadEmp->name : null;

                        $techs = $project->technology;
                        if (is_string($techs)) { $techs = json_decode($techs, true); }
                        $techList = is_array($techs) ? array_values(array_filter($techs)) : ($techs ? [$techs] : []);

                        $teamList = [];
                        if (is_array($project->assigned_data)) {
                            foreach ($project->assigned_data as $assignment) {
                                foreach ($assignment['employee_ids'] ?? [] as $employeeId) {
                                    if (isset($employees[$employeeId])) {
                                        $empObj = $employees[$employeeId];
                                        $av = optional($empObj->user)->avatar;
                                        $hasAv = !empty($av)
                                            && $av !== 'avatar.png'
                                            && (file_exists(public_path('storage/uploads/avatar/' . $av)) || file_exists(storage_path('app/public/uploads/avatar/' . $av)));
                                        $teamList[$employeeId] = [
                                            'name' => $empObj->name ?: (optional($empObj->user)->name ?? __('Unknown')),
                                            'avatar' => $hasAv ? asset('storage/uploads/avatar/' . $av) : null,
                                        ];
                                    }
                                }
                            }
                        }
                        $teamList = array_values($teamList);
                        $teamNames = array_column($teamList, 'name');
                    @endphp
                    <tr class="project-row">
                        <td>
                            <a href="{{ route('projects.show', $project->id) }}" class="hrm-project-name">
                                {{ $project->project_name }}
                            </a>
                            <div class="hrm-project-sub">
                                @if($project->client_name)
                                    <span><i class="ti ti-building me-1"></i>{{ $project->client_name }}</span>
                                @endif
                                @if($leadName)
                                    <span class="hrm-lead-chip" title="{{ __('Team Lead') }}">
                                        <i class="ti ti-crown"></i> {{ $leadName }}
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="hrm-type-badges">
                                @foreach(array_filter(array_map('trim', explode(',', (string) $project->project_type))) as $type)
                                    <span class="hrm-type-badge">{{ $type }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td>
                            <div class="hrm-timeline">
                                {{ $isValidStart ? \Carbon\Carbon::parse($project->project_startdate)->format('d M Y') : __('Not set') }}
                                <span style="color:#94a3b8; margin:0 3px;">→</span>
                                {{ $isValidEnd ? \Carbon\Carbon::parse($project->project_enddate)->format('d M Y') : __('No Deadline') }}
                            </div>
                            <span class="hrm-health-pill {{ $healthClass }}">
                                {{ $project->project_health }}
                            </span>
                        </td>
                        <td>
                            @if(count($techList) > 0)
                                <div class="hrm-tech-wrap">
                                    @foreach(array_slice($techList, 0, 3) as $tech)
                                        <span class="hrm-tech-badge">{{ $tech }}</span>
                                    @endforeach
                                    @if(count($techList) > 3)
                                        <span class="hrm-more-badge" data-bs-toggle="tooltip" title="{{ implode(', ', array_slice($techList, 3)) }}">
                                            +{{ count($techList) - 3 }}
                                        </span>
                                    @endif
                                </div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        @if(Auth::user()->type != 'employee' || Auth::user()->isTester())
                        <td>
                            @if(count($teamList) > 0)
                                <div class="hrm-team-stack" data-bs-toggle="tooltip" title="{{ implode(', ', $teamNames) }}">
                                    @foreach(array_slice($teamList, 0, 4) as $idx => $memberItem)
                                        @php
                                            $memberName = $memberItem['name'];
                                            $parts = preg_split('/\s+/', trim($memberName));
                                            $initials = strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[count($parts) - 1] ?? '', 0, 1));
                                            if (strlen($initials) < 2) { $initials = strtoupper(substr($memberName, 0, 2)); }
                                            $bgColor = $avatarPalette[$idx % count($avatarPalette)];
                                        @endphp
                                        @if(!empty($memberItem['avatar']))
                                            <img src="{{ $memberItem['avatar'] }}" alt="{{ $memberName }}" class="hrm-avatar-circle" style="object-fit:cover; background:#fff;">
                                        @else
                                            <span class="hrm-avatar-circle" style="background:{{ $bgColor }};">{{ $initials }}</span>
                                        @endif
                                    @endforeach
                                    @if(count($teamList) > 4)
                                        <span class="hrm-avatar-circle hrm-avatar-more">+{{ count($teamList) - 4 }}</span>
                                    @endif
                                    <span class="hrm-team-meta">{{ count($teamList) }} {{ \Illuminate\Support\Str::plural('member', count($teamList)) }}</span>
                                    <span class="hrm-sr-only">{{ implode(' ', $teamNames) }}</span>
                                </div>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        @endif
                        @if(Auth::user()->type != 'hr' && (Gate::check('Edit Meeting') || Gate::check('Delete Meeting') || Auth::user()->isTester()))
                        <td>
                            <div class="d-flex align-items-center gap-2 justify-content-center">
                                <a href="{{ route('projects.show', $project->id) }}"
                                   class="hrm-icon-btn hrm-icon-btn-green" data-bs-toggle="tooltip" title="{{ __('View Project') }}">
                                    <i class="ti ti-eye"></i>
                                </a>
                                @if(Gate::check('Edit Meeting') || Auth::user()->isTester() || Auth::user()->type == 'company')
                                <a href="#"
                                   class="hrm-icon-btn hrm-icon-btn-blue"
                                   data-url="{{ route('projects.edit', $project->id) }}"
                                   data-ajax-popup="true" data-size="lg"
                                   data-title="{{ __('Edit Project') }}"
                                   data-bs-toggle="tooltip" title="{{ __('Edit') }}">
                                    <i class="ti ti-pencil"></i>
                                </a>
                                @endif
                                @if(Gate::check('Delete Meeting') || Auth::user()->isTester() || Auth::user()->type == 'company')
                                {!! Form::open(['method' => 'DELETE', 'route' => ['projects.destroy', $project->id], 'style' => 'display:inline']) !!}
                                <a href="#"
                                   class="hrm-icon-btn hrm-icon-btn-red bs-pass-para"
                                   data-bs-toggle="tooltip" title="{{ __('Delete Project') }}">
                                    <i class="ti ti-trash"></i>
                                </a>
                                {!! Form::close() !!}
                                @endif
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr class="hrm-empty-row">
                        <td colspan="6">
                            <div class="hrm-empty-icon-wrap"><i class="ti ti-clipboard-list"></i></div>
                            <h6 style="color:#374151; font-weight:700; margin-bottom:6px;">{{ __('No projects found') }}</h6>
                            <p style="color:#6b7280; font-size:0.85rem; margin:0;">{{ __('Add your first project to get started.') }}</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@section('scripts')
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

    $(document).ready(function() {
        // Delete functionality
        $(document).on('click', '.bs-pass-para', function(e) {
            e.preventDefault();
            const button = $(this);
            const form = button.closest('form');
            const row = form.closest('tr');

            if (!confirm('{{ __("Are you sure you want to delete this project?") }}')) return;

            button.prop('disabled', true);

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },
                success: function(response) {
                    if (response.success) {
                        row.fadeOut(400, function() { $(this).remove(); });
                    } else {
                        alert(response.message);
                        button.prop('disabled', false);
                    }
                },
                error: function() {
                    alert('{{ __("Server error occurred") }}');
                    button.prop('disabled', false);
                }
            });
        });
    });
</script>
@endsection
@endsection
