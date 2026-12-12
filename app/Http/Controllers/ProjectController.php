<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Termination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class ProjectController extends Controller
{
    /**
     * Subquery to exclude terminated employees (employees existing in `terminations` table).
     */
    protected function terminatedEmployeeSubquery($query)
    {
        return $query->select('employee_id')->from('terminations');
    }

    /**
     * Employees who can still be assigned: approved, not terminated,
     * not resigned, and their login is active.
     */
    protected function activeEmployees()
    {
        return Employee::query()
            ->where('approval_status', 'approved')
            ->whereNotIn('id', function ($q) {
                $this->terminatedEmployeeSubquery($q);
            })
            ->whereNotIn('id', function ($q) {
                $q->select('employee_id')
                    ->from('resignations')
                    ->whereNotNull('employee_id')
                    ->whereDate('resignation_date', '<=', now());
            })
            ->whereHas('user', function ($q) {
                $q->where('is_active', 1);
            });
    }

    protected function onlyActiveAssignments($assignedData): array
    {
        if (!is_array($assignedData)) {
            return [];
        }

        $activeIds = array_flip(
            $this->activeEmployees()->pluck('id')->map(function ($id) {
                return (int) $id;
            })->all()
        );

        $filtered = [];
        foreach ($assignedData as $assignment) {
            if (!is_array($assignment)) {
                continue;
            }
            $ids = array_values(array_filter((array) ($assignment['employee_ids'] ?? []), function ($id) use ($activeIds) {
                return isset($activeIds[(int) $id]);
            }));
            if ($ids === []) {
                continue;
            }
            $assignment['employee_ids'] = $ids;
            if (!empty($assignment['employees']) && is_array($assignment['employees'])) {
                $assignment['employees'] = array_values(array_filter($assignment['employees'], function ($emp) use ($activeIds) {
                    return is_array($emp) && isset($activeIds[(int) ($emp['id'] ?? 0)]);
                }));
            }
            $filtered[] = $assignment;
        }

        return $filtered;
    }
    
    public function index(Request $request)
    {
        $allProjects = Project::orderBy('project_name')->get();

        // Preload filter dropdown options from all projects
        $departmentIds = [];
        $employeeIds = [];
        $siteHeadIds = [];
        $allTypes = [];

        foreach ($allProjects as $project) {
            if (is_array($project->assigned_data)) {
                foreach ($project->assigned_data as $assignment) {
                    if (!empty($assignment['department_id'])) {
                        $departmentIds[] = $assignment['department_id'];
                    }
                    if (!empty($assignment['employee_ids']) && is_array($assignment['employee_ids'])) {
                        $employeeIds = array_merge($employeeIds, $assignment['employee_ids']);
                    }
                }
            }
            if ($project->site_heads && is_array($project->site_heads)) {
                $siteHeadIds = array_merge($siteHeadIds, $project->site_heads);
            }
            foreach (array_filter(array_map('trim', explode(',', (string) $project->project_type))) as $t) {
                $allTypes[$t] = $t;
            }
        }
        ksort($allTypes);

        $departmentIds = array_unique($departmentIds);
        $employeeIds = array_unique($employeeIds);
        $siteHeadIds = array_unique($siteHeadIds);
        $leadIds = $allProjects->pluck('project_lead')->filter()->unique()->values()->all();

        // Preload data
        $departments = Department::whereIn('id', $departmentIds)->get()->keyBy('id');
        $employees = $this->activeEmployees()->with('user')->whereIn('id', $employeeIds)->orderBy('name')->get()->keyBy('id');
        $siteHeads = $this->activeEmployees()->with('user')->whereIn('id', $siteHeadIds)->get()->keyBy('id');
        $teamLeads = Employee::with('user')->whereIn('id', $leadIds)->orderBy('name')->get()->keyBy('id');

        // Apply filters
        $selectedHealth = $request->input('health');
        $selectedType = $request->input('type');
        $selectedLeadId = $request->input('lead_id');
        $selectedEmployeeId = $request->input('employee_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $projects = $allProjects->filter(function ($project) use (
            $selectedHealth, $selectedType, $selectedLeadId, $selectedEmployeeId, $startDate, $endDate
        ) {
            if ($selectedHealth && $project->project_health !== $selectedHealth) {
                return false;
            }
            if ($selectedType) {
                $types = array_map('trim', explode(',', (string) $project->project_type));
                if (!in_array($selectedType, $types, true)) {
                    return false;
                }
            }
            if ($selectedLeadId && (string) $project->project_lead !== (string) $selectedLeadId) {
                return false;
            }
            if ($selectedEmployeeId) {
                $isLead = (string) $project->project_lead === (string) $selectedEmployeeId;
                if (!$isLead && !$this->employeeIsAssigned($project, $selectedEmployeeId)) {
                    return false;
                }
            }
            if ($startDate) {
                $pStart = $project->project_startdate;
                if (empty($pStart) || str_starts_with($pStart, '0000') || $pStart < $startDate) {
                    return false;
                }
            }
            if ($endDate) {
                $pEnd = $project->project_enddate;
                if (empty($pEnd) || str_starts_with($pEnd, '0000') || $pEnd > $endDate) {
                    return false;
                }
            }
            return true;
        })->values();

        return view('projects.index', compact(
            'projects', 'allProjects', 'departments', 'employees', 'siteHeads', 'teamLeads', 'allTypes',
            'selectedHealth', 'selectedType', 'selectedLeadId', 'selectedEmployeeId', 'startDate', 'endDate'
        ));
    }

    public function show(Project $project)
    {
        if (\Auth::user()->type == 'employee') {
            $employeeId = \Auth::user()->employee->id ?? 0;
            $isAssigned = (string) $project->project_lead === (string) $employeeId
                || $this->employeeIsAssigned($project, $employeeId);
            if (!$isAssigned && !\Auth::user()->can('Create Employee') && !\Auth::user()->isTester()) {
                return redirect()->back()->with('error', 'Permission denied.');
            }
        }
        
        $project->load(['modules', 'dailyUpdates.employee', 'dailyUpdates.module', 'delays.creator', 'documents.uploader', 'screenshots.uploader', 'activities.creator']);

        $assignedIds = [];
        foreach ((array) ($project->assigned_data ?? []) as $assignment) {
            if (!is_array($assignment)) {
                continue;
            }
            foreach ((array) ($assignment['employee_ids'] ?? []) as $eid) {
                if ($eid !== null && $eid !== '') {
                    $assignedIds[] = (int) $eid;
                }
            }
            foreach ((array) ($assignment['employees'] ?? []) as $empItem) {
                if (is_array($empItem) && !empty($empItem['id'])) {
                    $assignedIds[] = (int) $empItem['id'];
                }
            }
        }
        $assignedIds = array_values(array_unique($assignedIds));

        $teamLead = $project->project_lead
            ? Employee::with(['user', 'department', 'designation'])->find($project->project_lead)
            : null;

        $teamMembers = !empty($assignedIds)
            ? Employee::with(['user', 'department', 'designation'])
                ->whereIn('id', $assignedIds)
                ->orderBy('name')
                ->get()
            : collect();

        return view('projects.show', compact('project', 'teamLead', 'teamMembers'));
    }

    public function updateShareSettings(Request $request, Project $project)
    {
        if (\Auth::user()->type != 'company' && !\Auth::user()->isTester()) {
            abort(403);
        }

        $project->share_link_enabled = $request->has('share_link_enabled');
        $project->share_password = $request->share_password;

        if ($project->share_link_enabled && empty($project->share_token)) {
            $project->share_token = \Illuminate\Support\Str::random(32);
        }

        $project->save();

        return redirect()->back()->with('success', 'Project sharing settings updated successfully.');
    }

    public function myProjects()
    {
        $employeeId = \Auth::user()->employee->id ?? 0;

        $allProjects = Project::orderBy('project_name')->get();

        $leadProjects = $allProjects->filter(function ($project) use ($employeeId) {
            return (string) $project->project_lead === (string) $employeeId;
        })->values();

        $leadProjectIds = $leadProjects->pluck('id')->all();

        $assignedProjects = $allProjects->filter(function ($project) use ($employeeId, $leadProjectIds) {
            return !in_array($project->id, $leadProjectIds, true)
                && $this->employeeIsAssigned($project, $employeeId);
        })->values();

        $projects = $leadProjects->concat($assignedProjects)->values();

        return view('projects.my_projects', compact('projects', 'leadProjects', 'assignedProjects'));
    }

    private function ensureProjectLinksTableExists(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('project_links')) {
            \Illuminate\Support\Facades\Schema::create('project_links', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id')->nullable()->index();
                $table->string('project_name');
                $table->string('category', 100)->nullable();
                $table->string('website_url', 500)->nullable();
                $table->string('dashboard_url', 500)->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    private function buildProjectLinkRows(string $selectedCategory = 'All'): array
    {
        $this->ensureProjectLinksTableExists();

        $allProjects = Project::select('id', 'project_name', 'website_url', 'dashboard_url')
            ->orderBy('project_name')
            ->get();

        $savedLinks = \Illuminate\Support\Facades\DB::table('project_links')->get();
        $linksByProjectId = $savedLinks->whereNotNull('project_id')->keyBy('project_id');
        $customLinks = $savedLinks->whereNull('project_id')->values();

        $rows = collect();
        foreach ($allProjects as $p) {
            $meta = $linksByProjectId->get($p->id);
            $rows->push((object) [
                'row_key'       => 'project_' . $p->id,
                'project_id'    => $p->id,
                'link_id'       => $meta->id ?? null,
                'project_name'  => $p->project_name,
                'category'      => $meta->category ?? null,
                'website_url'   => $meta->website_url ?? $p->website_url,
                'dashboard_url' => $meta->dashboard_url ?? $p->dashboard_url,
                'is_custom'     => false,
            ]);
        }

        foreach ($customLinks as $c) {
            $rows->push((object) [
                'row_key'       => 'custom_' . $c->id,
                'project_id'    => null,
                'link_id'       => $c->id,
                'project_name'  => $c->project_name,
                'category'      => $c->category,
                'website_url'   => $c->website_url,
                'dashboard_url' => $c->dashboard_url,
                'is_custom'     => true,
            ]);
        }

        if ($selectedCategory !== 'All') {
            $rows = $rows->filter(function ($r) use ($selectedCategory) {
                return ($r->category ?? '') === $selectedCategory;
            })->values();
        }

        return [$allProjects, $rows];
    }

    public function projectLinks(Request $request)
    {
        if (\Auth::user()->type != 'company' && !\Auth::user()->isTester()) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $selectedCategory = $request->get('category', 'All');
        [$allProjects, $rows] = $this->buildProjectLinkRows($selectedCategory);
        $categories = ['Website', 'CRM', 'Mobile App', 'Dashboard', 'Client Portal', 'Internal Tool', 'Other'];

        return view('projects.links', [
            'projects'         => $allProjects,
            'rows'             => $rows,
            'categories'       => $categories,
            'selectedCategory' => $selectedCategory,
        ]);
    }

    public function exportProjectLinks(Request $request)
    {
        if (\Auth::user()->type != 'company' && !\Auth::user()->isTester()) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $selectedCategory = $request->get('category', 'All');
        [, $rows] = $this->buildProjectLinkRows($selectedCategory);

        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $selectedCategory));
        $fileName = 'project_links_' . trim($slug, '_') . '_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Project Name', 'Type', 'Category', 'Website URL', 'Dashboard URL']);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->project_name,
                    $row->is_custom ? 'Other' : 'Project',
                    $row->category ?? '-',
                    $row->website_url ?? '-',
                    $row->dashboard_url ?? '-',
                ]);
            }
            fclose($handle);
        }, $fileName, $headers);
    }

    public function storeProjectLink(Request $request)
    {
        if (\Auth::user()->type != 'company' && !\Auth::user()->isTester()) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $this->ensureProjectLinksTableExists();

        $request->validate([
            'project_choice'      => 'required|string',
            'custom_project_name' => 'nullable|string|max:255',
            'link_id'             => 'nullable|integer',
            'category'            => 'nullable|string|max:100',
            'website_url'         => 'nullable|url|max:500',
            'dashboard_url'       => 'nullable|url|max:500',
        ]);

        $choice = $request->project_choice;
        $category = trim((string) $request->category) ?: null;
        $websiteUrl = $request->website_url ?: null;
        $dashboardUrl = $request->dashboard_url ?: null;

        if ($choice === 'other') {
            $customName = trim((string) $request->custom_project_name);
            if ($customName === '') {
                return redirect()->back()->withInput()->with('error', __('Please enter a project name.'));
            }

            if ($request->filled('link_id')) {
                \Illuminate\Support\Facades\DB::table('project_links')
                    ->where('id', (int) $request->link_id)
                    ->whereNull('project_id')
                    ->update([
                        'project_name'  => $customName,
                        'category'      => $category,
                        'website_url'   => $websiteUrl,
                        'dashboard_url' => $dashboardUrl,
                        'updated_at'    => now(),
                    ]);
            } else {
                \Illuminate\Support\Facades\DB::table('project_links')->insert([
                    'project_id'    => null,
                    'project_name'  => $customName,
                    'category'      => $category,
                    'website_url'   => $websiteUrl,
                    'dashboard_url' => $dashboardUrl,
                    'created_by'    => \Auth::user()->creatorId(),
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }
        } else {
            $project = Project::findOrFail((int) $choice);
            $project->website_url = $websiteUrl;
            $project->dashboard_url = $dashboardUrl;
            $project->save();

            \Illuminate\Support\Facades\DB::table('project_links')->updateOrInsert(
                ['project_id' => $project->id],
                [
                    'project_name'  => $project->project_name,
                    'category'      => $category,
                    'website_url'   => $websiteUrl,
                    'dashboard_url' => $dashboardUrl,
                    'created_by'    => \Auth::user()->creatorId(),
                    'updated_at'    => now(),
                    'created_at'    => now(),
                ]
            );
        }

        return redirect()->route('project-links.index')->with('success', __('Project links saved successfully.'));
    }

    public function updateProjectLinks(Request $request, Project $project)
    {
        $request->merge(['project_choice' => (string) $project->id]);
        return $this->storeProjectLink($request);
    }

    public function myUpdates(Request $request)
    {
        $data = $this->buildMyUpdatesData($request);
        return view('projects.my_updates', $data);
    }

    public function exportMyUpdatesPdf(Request $request)
    {
        $data = $this->buildMyUpdatesData($request, true);
        $employee = \Auth::user()->employee;
        if ($employee) {
            $employee->load(['department', 'designation']);
        }
        $data['employee'] = $employee;
        $data['user'] = \Auth::user();
        $data['companyName'] = \App\Models\Utility::getValByName('company_name') ?: config('app.name', 'HRM');

        $safeEmp = preg_replace('/[^a-zA-Z0-9_-]+/', '_', trim((string) ($employee->name ?? \Auth::user()->name ?? 'employee')));
        $filename = 'Daily_Work_' . trim($safeEmp, '_') . '_' . $data['startDate'] . '_to_' . $data['endDate'] . '.pdf';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('projects.my_updates_pdf', $data)->setPaper('a4', 'portrait');
        return $pdf->download($filename);
    }

    private function buildMyUpdatesData(Request $request, bool $chronological = false): array
    {
        $employeeId = \Auth::user()->employee->id ?? 0;
        $tz = \App\Models\Utility::getValByName('timezone') ?: config('app.timezone', 'Asia/Kolkata');
        $now = \Carbon\Carbon::now($tz);
        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();

        $startDate = $request->input('start_date', $today);
        $endDate = $request->input('end_date', $today);
        if ($startDate && $endDate && $startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $myProjects = \App\Models\Project::with('modules')->orderBy('project_name')->get()
            ->filter(function ($project) use ($employeeId) {
                return (string) $project->project_lead === (string) $employeeId
                    || $this->employeeIsAssigned($project, $employeeId);
            })
            ->values();

        $orderDir = $chronological ? 'asc' : 'desc';
        $updatesQuery = \App\Models\ProjectDailyUpdate::where('employee_id', $employeeId)
            ->with('project', 'module')
            ->orderBy('work_date', $orderDir)
            ->orderBy('created_at', $orderDir);
        $generalTasksQuery = \App\Models\GeneralDailyTask::where('employee_id', $employeeId)
            ->orderBy('work_date', $orderDir)
            ->orderBy('created_at', $orderDir);

        if ($startDate && $endDate) {
            $updatesQuery->whereBetween('work_date', [$startDate, $endDate]);
            $generalTasksQuery->whereBetween('work_date', [$startDate, $endDate]);
        }

        $updates = $updatesQuery->get();
        $generalTasks = $generalTasksQuery->get();

        $totalWorkingHours = $updates->sum('hours_worked') + $generalTasks->sum('duration');

        \App\Models\AttendanceEmployee::resolvePastSinglePunches();
        $totalAvailableMinutes = 0;
        if ($employeeId && $startDate && $endDate) {
            $attendances = \App\Models\AttendanceEmployee::where('employee_id', $employeeId)
                ->whereBetween('date', [$startDate, $endDate])
                ->get(['date', 'clock_in', 'clock_out']);

            foreach ($attendances as $att) {
                if (empty($att->clock_in) || $att->clock_in === '00:00:00') {
                    continue;
                }
                $clockIn = \Carbon\Carbon::parse($att->date . ' ' . substr($att->clock_in, 0, 5) . ':00', $tz);
                if (empty($att->clock_out) || $att->clock_out === '00:00:00') {
                    if ($att->date === $today) {
                        $rawMinutes = (int) (max($now->timestamp - $clockIn->timestamp, 0) / 60);
                        $totalAvailableMinutes += \App\Models\AttendanceEmployee::netWorkUpdateMinutes($rawMinutes, $att->date);
                    }
                    continue;
                }
                $clockOut = \Carbon\Carbon::parse($att->date . ' ' . substr($att->clock_out, 0, 5) . ':00', $tz);
                if ($clockOut->timestamp < $clockIn->timestamp) {
                    $clockOut->addDay();
                }
                $rawMinutes = (int) (max($clockOut->timestamp - $clockIn->timestamp, 0) / 60);
                $totalAvailableMinutes += \App\Models\AttendanceEmployee::netWorkUpdateMinutes($rawMinutes, $att->date);
            }
        }
        $totalAvailableHours = $totalAvailableMinutes / 60;
        $loggedMinutes = (int) round(((float) $totalWorkingHours) * 60);
        $remainingHours = ($totalAvailableMinutes - $loggedMinutes) / 60;

        $punchedInToday = false;
        if ($employeeId) {
            $todayAttendance = \App\Models\AttendanceEmployee::where('employee_id', $employeeId)
                ->where('date', $today)
                ->first(['clock_in', 'clock_out']);
            $punchedInToday = $todayAttendance
                && !empty($todayAttendance->clock_in) && $todayAttendance->clock_in !== '00:00:00';
        }
        $maxWorkDate = $punchedInToday ? $today : $yesterday;
        $requestedWorkDate = $request->input('work_date');
        $defaultWorkDate = ($requestedWorkDate && $requestedWorkDate <= $maxWorkDate) ? $requestedWorkDate : $maxWorkDate;

        return compact(
            'updates', 'generalTasks', 'startDate', 'endDate',
            'totalAvailableHours', 'totalWorkingHours', 'remainingHours', 'myProjects',
            'defaultWorkDate', 'maxWorkDate'
        );
    }

    public function create()
    {
        if (Auth::user()->can('Create Employee') || Auth::user()->type == 'company' || Auth::user()->isTester()) {
            $branches = Branch::all(); // Add this line
            $departments = Department::all();
            
            $uiUxDept = Department::where('name', 'UI-UX Designer')->first();
            $uiUxDeptId = $uiUxDept ? $uiUxDept->id : '';
            
            $employees = $this->activeEmployees()->with('user')->get();
            $teamLeaders = $this->activeEmployees()->with('user')->where('is_team_leader', 1)->get();
                
            return view('projects.create', compact('branches', 'departments', 'employees', 'uiUxDeptId', 'teamLeaders')); // Add branches
        }
        return redirect()->back()->with('error', 'Permission denied.');
    }

    public function store(Request $request)
    {
        \Log::debug('Request data:', $request->all()); // Add this line
        try {
            // Validate with proper error messages
            $validated = $request->validate([
                'project_name' => 'required|string|max:255',
                'client_name' => 'required|string|max:255',
                'project_description' => 'nullable|string',
                'location' => 'nullable|string|max:255',
                'project_type' => 'required|array',
                'project_type.*' => 'string',
                'project_startdate' => 'nullable|date',
                'project_days' => 'nullable|integer|min:1',
                'project_enddate' => 'nullable|date|after_or_equal:project_startdate',
                'estimated_hours' => 'nullable|numeric|min:0',
                'status' => 'nullable|string|in:on_boarding,on_hold,assigned,in_progress,completed',
                'current_status' => 'nullable|string|max:255',
                'technology' => 'nullable|array',
                'technology.*' => 'string',
                'custom_technology' => 'nullable|string',
                'delay_reason' => 'nullable|string',
                'assigned_data' => 'required|json',
                'site_heads' => 'nullable|array',
                'site_heads.*' => 'exists:employees,id',
                'ui_ux_required' => 'nullable|boolean',
                'website_url' => 'nullable|url|max:255',
                'dashboard_url' => 'nullable|url|max:255',
                'project_lead' => 'nullable|exists:employees,id',
            ], [
                'project_name.required' => 'The project name field is required.',
                'assigned_data.required' => 'You must assign at least one employee.',
                'assigned_data.json' => 'Invalid assignment data format.',
                'project_enddate.after_or_equal' => 'The end date must be after or equal to the start date.',
            ]);

            \Log::debug('Validated data:', $validated); // Add this line

            // Ensure required fields exist before using them
            if (!isset($validated['project_name'])) {
                throw new \Exception('Project name is missing');
            }

            DB::beginTransaction();

            $assignedData = json_decode($validated['assigned_data'], true);

            $technologies = $validated['technology'] ?? [];
            if (in_array('Other', $technologies) && !empty($validated['custom_technology'])) {
                $technologies[] = $validated['custom_technology'];
                $technologies = array_diff($technologies, ['Other']);
            }
            $technologies = array_values($technologies); // Reindex array
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON in assigned_data');
            }

            $projectData = [
                'project_name' => $validated['project_name'],
                'client_name' => $validated['client_name'],
                'project_description' => $validated['project_description'] ?? null,
                'location' => $validated['location'] ?? null,
                'project_type' => implode(', ', $validated['project_type']),
                'status' => $validated['status'] ?? 'on_boarding',
                'current_status' => $validated['current_status'] ?? null,
                'technology' => $technologies,
                'delay_reason' => $validated['delay_reason'] ?? null,
                'assigned_data' => $assignedData,
                'created_by' => auth()->id(),
                'site_heads' => $validated['site_heads'] ?? null,
                'estimated_hours' => $validated['estimated_hours'] ?? 0,
                'ui_ux_required' => $request->has('ui_ux_required') ? 1 : 0,
                'has_urls' => $request->has('has_urls') ? 1 : 0,
                'website_url' => $validated['website_url'] ?? null,
                'dashboard_url' => $validated['dashboard_url'] ?? null,
                'project_lead' => $validated['project_lead'] ?? null,
            ];

            // Only add dates if they are provided
            if (!empty($validated['project_startdate'])) {
                $projectData['project_startdate'] = $validated['project_startdate'];
            }
            if (isset($validated['project_days'])) {
                $projectData['project_days'] = $validated['project_days'];
            }

            if (!empty($validated['project_enddate'])) {
                $projectData['project_enddate'] = $validated['project_enddate'];
            }

            $project = Project::create($projectData);

            DB::commit();

            $employeeIds = collect($assignedData)->pluck('employee_ids')->flatten()->unique()->all();
            $this->notifyAssignedEmployees($project, $employeeIds);

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'redirect' => route('projects.index'),
                    'message' => 'Project created successfully!'
                ]);
            }
            
            return redirect()->route('projects.index')->with('success', 'Project created successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Project creation failed: '.$e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()->withInput()->with('error', 'Error: ' . $e->getMessage());
        }
    }


    public function edit($id)
    {
        if (Auth::user()->can('Edit Employee') || Auth::user()->type == 'company' || Auth::user()->isTester()) {
            $project = Project::findOrFail($id);
            $branches = Branch::all(); // Add this line
            $departments = Department::all();
            
            $uiUxDept = Department::where('name', 'UI-UX Designer')->first();
            $uiUxDeptId = $uiUxDept ? $uiUxDept->id : '';
            
            $employees = $this->activeEmployees()->with('user')->get();
            $teamLeaders = $this->activeEmployees()->with('user')->where('is_team_leader', 1)->get();
            
            if (is_string($project->assigned_data)) {
                $decoded = json_decode($project->assigned_data, true);
                $project->assigned_data = (json_last_error() === JSON_ERROR_NONE) ? $decoded : [];
            } elseif (!is_array($project->assigned_data)) {
                $project->assigned_data = [];
            }
            $project->assigned_data = $this->onlyActiveAssignments($project->assigned_data);
            
            return view('projects.edit', compact('project', 'branches', 'departments', 'employees', 'uiUxDeptId', 'teamLeaders')); // Add branches
        }
        return redirect()->back()->with('error', 'Permission denied.');
    }

    public function update(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'project_name' => 'required|string|max:255',
                'client_name' => 'required|string|max:255',
                'project_description' => 'nullable|string',
                'location' => 'nullable|string|max:255',
                'project_type' => 'required|array',
                'project_type.*' => 'string',
                'project_startdate' => 'nullable|date',
                'project_days' => 'nullable|integer|min:1',
                'project_enddate' => 'nullable|date|after_or_equal:project_startdate',
                'estimated_hours' => 'nullable|numeric|min:0',
                'status' => 'nullable|string|in:on_boarding,on_hold,assigned,in_progress,completed',
                'current_status' => 'nullable|string|max:255',
                'technology' => 'nullable|array',
                'technology.*' => 'string',
                'custom_technology' => 'nullable|string',
                'delay_reason' => 'nullable|string',
                'assigned_data' => 'required|json',
                'site_heads' => 'nullable|array',
                'site_heads.*' => 'exists:employees,id',
                'ui_ux_required' => 'nullable|boolean',
                'website_url' => 'nullable|url|max:255',
                'dashboard_url' => 'nullable|url|max:255',
                'project_lead' => 'nullable|exists:employees,id',
            ]);

            DB::beginTransaction();

            // Decode assigned data array
            $assignedData = json_decode($validated['assigned_data'], true);

            $technologies = $validated['technology'] ?? [];
            if (in_array('Other', $technologies) && !empty($validated['custom_technology'])) {
                $technologies[] = $validated['custom_technology'];
                $technologies = array_diff($technologies, ['Other']);
            }
            $technologies = array_values($technologies); // Reindex array

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON in assigned_data');
            }

            // Prepare update data
            $project = Project::findOrFail($id);
            
            $updateData = [
                'project_name' => $validated['project_name'],
                'client_name' => $validated['client_name'],
                'project_description' => $validated['project_description'] ?? null,
                'location' => $validated['location'] ?? null,
                'project_type' => implode(', ', $validated['project_type']),
                'status' => $validated['status'] ?? 'on_boarding',
                'current_status' => $validated['current_status'] ?? null,
                'technology' => $technologies,
                'delay_reason' => $validated['delay_reason'] ?? null,
                'assigned_data' => $assignedData,
                'site_heads' => $validated['site_heads'] ?? null,
                'estimated_hours' => $validated['estimated_hours'] ?? 0,
                'ui_ux_required' => $request->has('ui_ux_required') ? 1 : 0,
                'has_urls' => $request->has('has_urls') ? 1 : 0,
                'website_url' => $validated['website_url'] ?? null,
                'dashboard_url' => $validated['dashboard_url'] ?? null,
                'project_lead' => $validated['project_lead'] ?? null,
            ];

            // Only update dates if they are provided
            if (!empty($validated['project_startdate'])) {
                $updateData['project_startdate'] = $validated['project_startdate'];
            } else {
                $updateData['project_startdate'] = null;
            }
            if (isset($validated['project_days'])) {
                $updateData['project_days'] = $validated['project_days'];
            } else {
                $updateData['project_days'] = null;
            }

            if (!empty($validated['project_enddate'])) {
                $updateData['project_enddate'] = $validated['project_enddate'];
            } else {
                $updateData['project_enddate'] = null;
            }

            // Get old assignees before update
            $oldAssignees = [];
            if ($project->assigned_data) {
                $oldAssignees = collect(is_string($project->assigned_data) ? json_decode($project->assigned_data, true) : $project->assigned_data)
                                    ->pluck('employee_ids')->flatten()->unique()->toArray();
            }

            $project->update($updateData);

            DB::commit();

            $newAssignees = collect($assignedData)->pluck('employee_ids')->flatten()->map(function ($id) {
                return (string) $id;
            })->unique()->all();
            $oldAssignees = array_map('strval', $oldAssignees);
            $newlyAssignedIds = array_values(array_diff($newAssignees, $oldAssignees));
            $this->notifyAssignedEmployees($project, $newlyAssignedIds);

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'redirect' => route('projects.index'),
                    'message' => 'Project updated successfully!'
                ]);
            }
            
            return redirect()->route('projects.index')->with('success', 'Project updated successfully!');

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed: ' . implode(', ', collect($e->errors())->flatten()->toArray())
                ], 422);
            }
            
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Project update failed: '.$e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()->withInput()->with('error', 'Error: ' . $e->getMessage());
        }
    }


    public function getEmployeesByDepartment($id, Request $request)
    {
        try {
            $employees = $this->activeEmployees()
                ->where('department_id', $id)
                ->whereHas('user', function($query) {
                    $query->where('type', 'employee');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'department_id']);
                
            return response()->json($employees);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to load employees',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Return employees grouped by department for multiple departments.
     * Expected response shape:
     * [
     *   { department_id: 1, employees: [{id: 10, name: "A"}, ...] },
     *   ...
     * ]
     */
    public function getEmployeesByDepartments(Request $request)
    {
        try {
            $departmentIds = $request->input('department_ids', []);
            if (!is_array($departmentIds) || empty($departmentIds)) {
                return response()->json([]);
            }

            $employees = $this->activeEmployees()
                ->whereIn('department_id', $departmentIds)
                ->whereHas('user', function ($query) {
                    $query->where('type', 'employee');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'last_name', 'department_id'])
                ->groupBy('department_id');

            $response = [];
            foreach ($departmentIds as $deptId) {
                $deptId = (int) $deptId;
                $response[] = [
                    'department_id' => $deptId,
                    'employees' => ($employees->get($deptId) ?? collect([]))->values(),
                ];
            }

            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to load employees',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function getDepartmentsByBranch($branchId)
    {
        try {
            $departments = Department::where('branch_id', $branchId)
                ->orderBy('name')
                ->get(['id', 'name']);
                
            return response()->json($departments);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to load departments',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    

 
    public function destroy(Project $project)
    {
        if (!Auth::user()->can('Delete Employee') && Auth::user()->type != 'company' && !Auth::user()->isTester()) {
            abort(403, 'Permission Denied');
        }

        $project->delete();
        return redirect()->route('projects.index')->with('success', 'Project deleted successfully!');
    }

    public function getDepartmentsById(Request $request)
{
    try {
        $departmentIds = $request->input('department_ids', []);
        
        if (empty($departmentIds)) {
            return response()->json([]);
        }

        $departments = Department::whereIn('id', $departmentIds)
            ->orderBy('name')
            ->get(['id', 'name']);
            
        return response()->json($departments);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Failed to load departments',
            'message' => $e->getMessage()
        ], 500);
    }
}

    private function employeeIsAssigned(Project $project, $employeeId): bool
    {
        $needle = (string) $employeeId;
        foreach ($project->assigned_data ?? [] as $data) {
            if (!is_array($data)) {
                continue;
            }
            foreach ((array) ($data['employee_ids'] ?? []) as $id) {
                if ((string) $id === $needle) {
                    return true;
                }
            }
            foreach ((array) ($data['employees'] ?? []) as $emp) {
                if (is_array($emp) && (string) ($emp['id'] ?? '') === $needle) {
                    return true;
                }
            }
        }

        return false;
    }

    private function notifyAssignedEmployees(Project $project, array $employeeIds): void
    {
        $employeeIds = array_values(array_unique(array_filter($employeeIds, function ($id) {
            return $id !== null && $id !== '';
        })));
        if ($employeeIds === []) {
            return;
        }

        try {
            $users = \App\Models\User::whereHas('employee', function ($q) use ($employeeIds) {
                $q->whereIn('id', $employeeIds);
            })->get();

            if ($users->isEmpty()) {
                return;
            }

            $title = 'New Project Assigned';
            $body = (string) $project->project_name;
            $url = route('projects.show', $project->id);

            foreach ($users as $userToNotify) {
                $userToNotify->notify(new \App\Notifications\ProjectAssignmentNotification($project));
            }

            app(\App\Services\FcmPushService::class)->sendToUsers(
                $users->pluck('id')->all(),
                $title,
                $body,
                [
                    'type' => 'project_assigned',
                    'url' => $url,
                    'project_id' => (string) $project->id,
                ]
            );
        } catch (\Throwable $e) {
            \Log::warning('Project assignment notification failed: ' . $e->getMessage());
        }
    }
}