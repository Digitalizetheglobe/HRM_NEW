<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Employee;
use App\Models\ProjectDailyUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class ProjectReportController extends Controller
{
    public function index(Request $request)
    {
        if (Auth::user()->type != 'company' && !Auth::user()->isTester()) {
            abort(403);
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $selectedProjectId = $request->input('project_id');
        $selectedHealth = $request->input('health');
        $selectedStatus = $request->input('status');
        $selectedLeadId = $request->input('lead_id');
        $activeTab = $request->input('tab') === 'employees' ? 'employees' : 'projects';

        $allProjectsList = Project::orderBy('project_name')->get(['id', 'project_name', 'project_lead']);
        $leadIds = $allProjectsList->pluck('project_lead')->filter()->unique()->values();
        $teamLeads = Employee::whereIn('id', $leadIds)->orderBy('name')->get(['id', 'name', 'last_name'])->keyBy('id');

        $projectsQuery = Project::with(['modules', 'dailyUpdates' => function ($q) use ($startDate, $endDate) {
            if ($startDate && $endDate) {
                $q->whereBetween('work_date', [$startDate, $endDate]);
            } elseif ($startDate) {
                $q->where('work_date', '>=', $startDate);
            } elseif ($endDate) {
                $q->where('work_date', '<=', $endDate);
            }
        }])->orderBy('project_name');

        if ($selectedProjectId) {
            $projectsQuery->where('id', $selectedProjectId);
        }
        if ($selectedStatus) {
            $projectsQuery->where('status', $selectedStatus);
        }
        if ($selectedLeadId) {
            $projectsQuery->where('project_lead', $selectedLeadId);
        }

        $projects = $projectsQuery->get();

        if ($selectedHealth) {
            $projects = $projects->filter(function ($p) use ($selectedHealth) {
                return $p->project_health === $selectedHealth;
            })->values();
        }

        $projects->each(function ($project) use ($teamLeads) {
            $approved = $project->dailyUpdates->where('status', 'approved');
            $pending = $project->dailyUpdates->where('status', 'pending');
            $project->period_approved_hours = round((float) $approved->sum('hours_worked'), 2);
            $project->period_pending_hours = round((float) $pending->sum('hours_worked'), 2);
            $project->period_updates_count = $project->dailyUpdates->count();
            $project->lead_name = $project->project_lead && isset($teamLeads[$project->project_lead])
                ? $teamLeads[$project->project_lead]->name
                : null;
        });

        if ($request->input('export') === 'csv' && $activeTab === 'projects') {
            $fileName = 'project_reports_' . date('Y-m-d') . '.csv';
            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ];

            return response()->streamDownload(function () use ($projects) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [
                    'Project', 'Client', 'Team Lead', 'Priority', 'Health',
                    'Start Date', 'Deadline', 'Modules', 'Progress (%)',
                    'Logged Hours (Approved)', 'Pending Hours', 'Total Actual Hours',
                ]);
                foreach ($projects as $project) {
                    fputcsv($handle, [
                        $project->project_name,
                        $project->client_name,
                        $project->lead_name ?? '-',
                        $project->project_priority ?? '-',
                        $project->project_health,
                        $project->project_startdate ?: '-',
                        $project->project_enddate ?: '-',
                        $project->modules->count(),
                        (int) ($project->project_progress ?? 0),
                        number_format($project->period_approved_hours, 2, '.', ''),
                        number_format($project->period_pending_hours, 2, '.', ''),
                        number_format((float) ($project->actual_hours ?? 0), 2, '.', ''),
                    ]);
                }
                fclose($handle);
            }, $fileName, $headers);
        }

        $filteredProjectIds = $projects->pluck('id')->all();

        $updatesFilter = function ($q) use ($startDate, $endDate, $filteredProjectIds, $selectedProjectId, $selectedHealth, $selectedStatus, $selectedLeadId) {
            if ($startDate && $endDate) {
                $q->whereBetween('work_date', [$startDate, $endDate]);
            } elseif ($startDate) {
                $q->where('work_date', '>=', $startDate);
            } elseif ($endDate) {
                $q->where('work_date', '<=', $endDate);
            }
            if ($selectedProjectId || $selectedHealth || $selectedStatus || $selectedLeadId) {
                $q->whereIn('project_id', $filteredProjectIds ?: [-1]);
            }
        };

        $employees = Employee::notTerminated()
            ->whereHas('dailyUpdates', $updatesFilter)
            ->with(['dailyUpdates' => function ($q) use ($updatesFilter) {
                $updatesFilter($q);
                $q->with('project');
            }])
            ->orderBy('name')
            ->get();

        if ($request->input('export') === 'csv' && $activeTab === 'employees') {
            $fileName = 'employee_project_reports_' . date('Y-m-d') . '.csv';
            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ];

            return response()->streamDownload(function () use ($employees) {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [
                    'Employee', 'Projects Worked', 'Approved Updates', 'Pending Updates',
                    'Approved Hours', 'Pending Hours', 'Latest Update',
                ]);
                foreach ($employees as $employee) {
                    $approved = $employee->dailyUpdates->where('status', 'approved');
                    $pending = $employee->dailyUpdates->where('status', 'pending');
                    $workedProjects = $employee->dailyUpdates->pluck('project.project_name')->filter()->unique()->implode(', ');
                    $latest = $employee->dailyUpdates->sortByDesc('work_date')->first();
                    fputcsv($handle, [
                        $employee->name,
                        $workedProjects ?: '-',
                        $approved->count(),
                        $pending->count(),
                        number_format((float) $approved->sum('hours_worked'), 2, '.', ''),
                        number_format((float) $pending->sum('hours_worked'), 2, '.', ''),
                        $latest ? $latest->work_date : '-',
                    ]);
                }
                fclose($handle);
            }, $fileName, $headers);
        }

        return view('reports.project_reports', compact(
            'projects', 'employees', 'allProjectsList', 'teamLeads',
            'startDate', 'endDate', 'selectedProjectId', 'selectedHealth', 'selectedStatus', 'selectedLeadId', 'activeTab'
        ));
    }

    public function employeeDailyReports(Request $request)
    {
        if (Auth::user()->type != 'company' && !Auth::user()->isTester()) {
            abort(403);
        }

        $updatesQuery = ProjectDailyUpdate::with(['employee.user', 'project', 'module'])
            ->whereHas('employee', function($q) {
                $q->notTerminated();
            });

        $generalTasksQuery = \App\Models\GeneralDailyTask::with(['employee.user'])
            ->whereHas('employee', function($q) {
                $q->notTerminated();
            });

        if ($request->filled('employee_id')) {
            $updatesQuery->where('employee_id', $request->employee_id);
            $generalTasksQuery->where('employee_id', $request->employee_id);
        }

        $startDate = $request->input('start_date', \Carbon\Carbon::now()->format('Y-m-d'));
        $endDate = $request->input('end_date', \Carbon\Carbon::now()->format('Y-m-d'));

        if ($startDate && $endDate) {
            $updatesQuery->whereBetween('work_date', [$startDate, $endDate]);
            $generalTasksQuery->whereBetween('work_date', [$startDate, $endDate]);
        }

        $updatesQuery->orderBy('created_at', 'desc');
        $updates = $updatesQuery->get();

        $generalTasksQuery->orderBy('created_at', 'desc');
        $generalTasks = $generalTasksQuery->get();

        $allEmployees = Employee::where('created_by', Auth::user()->creatorId())
            ->notTerminated()
            ->whereHas('user', function($q) {
                $q->where('type', 'employee');
            })->get()->pluck('name', 'id');

        $activeEmployees = Employee::where('created_by', Auth::user()->creatorId())
            ->where('is_active', 1)
            ->notTerminated()
            ->whereHas('user', function($q) {
                $q->where('type', 'employee')
                    ->where('is_active', 1)
                    ->where('is_disable', 1);
            })
            ->orderBy('name')
            ->get()
            ->pluck('name', 'id');

        $totalWorkingHours = 0;
        $totalAvailableHours = 0;
        $remainingHours = 0;

        if ($request->filled('employee_id') && $startDate && $endDate) {
            $totalWorkingHours = $updates->sum('hours_worked') + $generalTasks->sum('duration');

            $period = \Carbon\CarbonPeriod::create($startDate, $endDate);
            foreach ($period as $date) {
                if ($date->isWeekday()) {
                    $totalAvailableHours += 8;
                } elseif ($date->isSaturday()) {
                    $totalAvailableHours += 4;
                }
            }
            $remainingHours = $totalAvailableHours - $totalWorkingHours;
        }

        // Group project updates by employee + date
        $groupedUpdates = $updates->groupBy(function($u) {
            return $u->employee_id . '|' . $u->work_date;
        })->map(function($group) {
            $first = $group->first();
            return [
                'employee_id'   => $first->employee_id,
                'employee'      => $first->employee,
                'work_date'     => $first->work_date,
                'total_hours'   => $group->sum('hours_worked'),
                'entries'       => $group,
            ];
        })->values();

        // Group general tasks by employee + date
        $groupedTasks = $generalTasks->groupBy(function($t) {
            return $t->employee_id . '|' . $t->work_date;
        })->map(function($group) {
            $first = $group->first();
            return [
                'employee_id' => $first->employee_id,
                'employee'    => $first->employee,
                'work_date'   => $first->work_date,
                'total_hours' => $group->sum('duration'),
                'entries'     => $group,
            ];
        })->values();

        // Combine project updates and general tasks by employee + date for consolidated view
        $combined = collect();

        foreach ($updates as $update) {
            $key = $update->employee_id . '|' . $update->work_date;
            if (!$combined->has($key)) {
                $combined->put($key, [
                    'employee_id' => $update->employee_id,
                    'employee' => $update->employee,
                    'work_date' => $update->work_date,
                    'project_entries' => collect(),
                    'general_entries' => collect(),
                ]);
            }
            $combined->get($key)['project_entries']->push($update);
        }

        foreach ($generalTasks as $task) {
            $key = $task->employee_id . '|' . $task->work_date;
            if (!$combined->has($key)) {
                $combined->put($key, [
                    'employee_id' => $task->employee_id,
                    'employee' => $task->employee,
                    'work_date' => $task->work_date,
                    'project_entries' => collect(),
                    'general_entries' => collect(),
                ]);
            }
            $combined->get($key)['general_entries']->push($task);
        }

        $groupedReports = $combined->map(function($item) {
            $item['total_hours'] = $item['project_entries']->sum('hours_worked') + $item['general_entries']->sum('duration');
            
            // Set type tags
            $item['project_entries']->each(function($e) { $e->entry_type = 'project'; });
            $item['general_entries']->each(function($t) { $t->entry_type = 'general'; });
            
            // Combine all entries
            $item['all_entries'] = $item['project_entries']->concat($item['general_entries']);
            
            return $item;
        })->sortByDesc('work_date')->values();

        return view('reports.employee_daily_reports', compact(
            'updates', 'generalTasks', 'groupedUpdates', 'groupedTasks', 'groupedReports',
            'allEmployees', 'activeEmployees', 'startDate', 'endDate',
            'totalAvailableHours', 'totalWorkingHours', 'remainingHours'
        ));
    }

    public function publicClientReport(Request $request, $token)
    {
        $project = Project::with(['modules', 'dailyUpdates' => function($q) {
            $q->where('status', 'approved')->orderBy('work_date', 'desc')->take(10);
        }, 'dailyUpdates.employee', 'delays', 'documents', 'screenshots', 'activities' => function($q) {
            $q->orderBy('created_at', 'desc')->take(15);
        }])->where('share_token', $token)->firstOrFail();

        if (!$project->share_link_enabled) {
            abort(404);
        }

        if ($project->share_password) {
            // Check if authenticated via session
            if ($request->session()->get('project_auth_' . $project->id) !== true) {
                return view('reports.project_client_password', compact('project', 'token'));
            }
        }

        return view('reports.project_client_report', compact('project'));
    }

    public function verifyPassword(Request $request, $token)
    {
        $project = Project::where('share_token', $token)->firstOrFail();
        
        if ($request->password === $project->share_password) {
            $request->session()->put('project_auth_' . $project->id, true);
            return redirect()->route('project.public.report', $token);
        }

        return redirect()->back()->with('error', 'Incorrect password.');
    }
}
