<?php

namespace App\Http\Controllers;

use App\Models\AttendanceEmployee;
use App\Models\Employee;
use App\Models\GeneralDailyTask;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectDailyUpdate;
use App\Notifications\ProjectReportSubmittedNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class GeneralDailyTaskController extends Controller
{
    public function attendanceDuration(Request $request)
    {
        $request->validate([
            'work_date' => 'required|date',
        ]);

        $employeeId = $this->resolveReportEmployeeId($request);
        if (!$employeeId) {
            return response()->json(['found' => false]);
        }

        AttendanceEmployee::resolvePastSinglePunches();

        $att = AttendanceEmployee::where('employee_id', $employeeId)
            ->where('date', $request->work_date)
            ->first();

        if (!$att || empty($att->clock_in) || $att->clock_in === '00:00:00') {
            return response()->json([
                'found'     => false,
                'clock_in'  => null,
                'clock_out' => null,
                'hours'     => 0,
                'minutes'   => 0,
                'total_minutes' => 0,
                'entries'   => $this->loggedEntriesForDate($employeeId, $request->work_date),
            ]);
        }

        $tz = $this->companyTimezone();
        $now = Carbon::now($tz);
        $clockInFormatted = Carbon::parse($att->clock_in, $tz)->format('h:i A');
        $clockIn = Carbon::parse($att->date . ' ' . substr($att->clock_in, 0, 5) . ':00', $tz);
        $breakMinutes = AttendanceEmployee::workUpdateBreakMinutes($att->date);
        if (empty($att->clock_out) || $att->clock_out === '00:00:00') {
            $isToday = $att->date === $now->toDateString();
            $rawMinutes = $isToday ? (int) max(($now->timestamp - $clockIn->timestamp) / 60, 0) : 0;
            $elapsedMinutes = $isToday ? AttendanceEmployee::netWorkUpdateMinutes($rawMinutes, $att->date) : 0;
            $entries = $this->loggedEntriesForDate($employeeId, $request->work_date);
            $loggedMinutes = (int) array_sum(array_column($entries, 'minutes'));
            $remainingMinutes = max($elapsedMinutes - $loggedMinutes, 0);

            return response()->json([
                'found'             => true,
                'punched_out'       => false,
                'clock_in'          => $clockInFormatted,
                'clock_out'         => null,
                'hours'             => min(intdiv($elapsedMinutes, 60), 16),
                'minutes'           => $elapsedMinutes % 60,
                'total_minutes'     => $elapsedMinutes,
                'raw_minutes'       => $rawMinutes,
                'break_minutes'     => $breakMinutes,
                'logged_minutes'    => $loggedMinutes,
                'remaining_minutes' => $remainingMinutes,
                'overtime_minutes'  => max($loggedMinutes - $elapsedMinutes, 0),
                'entries'           => $entries,
            ]);
        }

        $clockOut = Carbon::parse($att->date . ' ' . substr($att->clock_out, 0, 5) . ':00', $tz);
        if ($clockOut->timestamp < $clockIn->timestamp) {
            $clockOut->addDay();
        }
        $rawMinutes = (int) (max($clockOut->timestamp - $clockIn->timestamp, 0) / 60);
        $totalMinutes = AttendanceEmployee::netWorkUpdateMinutes($rawMinutes, $att->date);
        $entries = $this->loggedEntriesForDate($employeeId, $request->work_date);
        $loggedMinutes = (int) array_sum(array_column($entries, 'minutes'));
        $remainingMinutes = max($totalMinutes - $loggedMinutes, 0);
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        return response()->json([
            'found'              => true,
            'punched_out'        => true,
            'clock_in'           => $clockInFormatted,
            'clock_out'          => Carbon::parse($att->clock_out)->format('h:i A'),
            'hours'              => min($hours, 16),
            'minutes'            => $minutes,
            'total_minutes'      => $totalMinutes,
            'raw_minutes'        => $rawMinutes,
            'break_minutes'      => $breakMinutes,
            'logged_minutes'     => $loggedMinutes,
            'remaining_minutes'  => $remainingMinutes,
            'overtime_minutes'   => max($loggedMinutes - $totalMinutes, 0),
            'entries'            => $entries,
        ]);
    }
    public function store(Request $request)
    {
        $employeeId = $this->resolveReportEmployeeId($request);
        if (!$employeeId) {
            $msg = __('Select an employee.');
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => $msg], 422);
            }
            return redirect()->back()->withInput()->with('error', $msg);
        }

        if ($request->has('tasks') && is_array($request->tasks)) {
            $request->validate([
                'project_name'             => 'nullable|string|max:255',
                'work_date'                => 'required|date',
                'total_day_minutes'        => 'required|integer|min:0',
                'tasks'                    => 'required|array|min:1',
                'tasks.*.kind'             => 'nullable|in:project,other',
                'tasks.*.task_title'       => 'nullable|string|max:255',
                'tasks.*.task_description' => 'nullable|string',
                'tasks.*.work_done'        => 'nullable|string',
                'tasks.*.project_id'       => 'nullable|integer',
                'tasks.*.module_id'        => 'nullable|integer',
                'tasks.*.hours'            => 'required|integer|min:0|max:24',
                'tasks.*.minutes'          => 'required|integer|min:0|max:59',
                'tasks.*.existing_id'      => 'nullable|integer',
                'tasks.*.existing_source'  => 'nullable|in:project,other',
                'tasks.*.attachments'      => 'nullable|array',
                'tasks.*.attachments.*'    => 'file|mimes:jpg,jpeg,png,gif,webp,pdf|max:10240',
            ]);

            $this->ensureAttachmentsColumns();

            if ($request->work_date > Carbon::today($this->companyTimezone())->toDateString()) {
                $msg = __('A future date is not allowed.');
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['message' => $msg], 422);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }

            $attendanceInfo = $this->workedDurationInfoForDate($employeeId, $request->work_date);
            $attendanceMinutes = $attendanceInfo['minutes'];
            if ($attendanceMinutes <= 0) {
                $msg = !empty($attendanceInfo['raw_minutes'])
                    ? __('Available work update time after :break min break is 0 minutes yet.', ['break' => $attendanceInfo['break_minutes'] ?? 45])
                    : __('Punch In is required before adding a work update.');
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['message' => $msg], 422);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }
            $tasksTotalMinutes = 0;
            foreach ($request->tasks as $idx => $t) {
                $m = ((int) $t['hours'] * 60) + (int) $t['minutes'];
                if ($m <= 0) {
                    return $this->workUpdateError($request, __('Work #:num duration must be greater than 0 minutes.', ['num' => $idx + 1]));
                }
                $tasksTotalMinutes += $m;
            }

            if ($attendanceInfo['punched_out'] && $tasksTotalMinutes !== $attendanceMinutes) {
                return $this->workUpdateError($request, __('Total work duration (:tasks mins) must match the punch time (:day mins).', [
                    'tasks' => $tasksTotalMinutes,
                    'day'   => $attendanceMinutes,
                ]));
            }
            if (!$attendanceInfo['punched_out'] && $tasksTotalMinutes > $attendanceMinutes) {
                return $this->workUpdateError($request, __('Total work duration (:tasks mins) cannot exceed elapsed punch time (:day mins).', [
                    'tasks' => $tasksTotalMinutes,
                    'day'   => $attendanceMinutes,
                ]));
            }

            $prepared = [];
            $submittedProjectIds = [];
            foreach ($request->tasks as $idx => $t) {
                $kind = ($t['kind'] ?? 'other') === 'project' ? 'project' : 'other';
                $taskMinutes = ((int) $t['hours'] * 60) + (int) $t['minutes'];
                $existing = null;
                $existingSource = ($t['existing_source'] ?? '') === 'project' ? 'project' : ((($t['existing_source'] ?? '') === 'other') ? 'other' : null);
                $existingId = (int) ($t['existing_id'] ?? 0);
                if ($existingId && $existingSource === 'project') {
                    $existing = ProjectDailyUpdate::where('id', $existingId)
                        ->where('employee_id', $employeeId)
                        ->whereDate('work_date', $request->work_date)
                        ->first();
                    if (!$existing) {
                        return $this->workUpdateError($request, __('Work #:num could not be updated.', ['num' => $idx + 1]));
                    }
                    $submittedProjectIds[] = $existing->id;
                    if ($existing->status === 'approved') {
                        $storedMinutes = (int) round(((float) $existing->hours_worked) * 60);
                        if ($kind !== 'project' || $taskMinutes !== $storedMinutes) {
                            return $this->workUpdateError($request, __('Approved work cannot be changed.'));
                        }
                    }
                } elseif ($existingId && $existingSource === 'other') {
                    $existing = GeneralDailyTask::where('id', $existingId)
                        ->where('employee_id', $employeeId)
                        ->whereDate('work_date', $request->work_date)
                        ->first();
                    if (!$existing) {
                        return $this->workUpdateError($request, __('Work #:num could not be updated.', ['num' => $idx + 1]));
                    }
                }

                if ($kind === 'project') {
                    $project = Project::with('modules')->find($t['project_id'] ?? 0);
                    if (!$project || !$this->employeeCanLogProject($project, $employeeId)) {
                        return $this->workUpdateError($request, __('Work #:num needs one of your projects.', ['num' => $idx + 1]));
                    }
                    $workDone = trim((string) ($t['work_done'] ?? ''));
                    if ($workDone === '') {
                        return $this->workUpdateError($request, __('Work #:num needs a description of the project work.', ['num' => $idx + 1]));
                    }
                    $moduleId = (int) ($t['module_id'] ?? 0);
                    if ($existing && $existing->status === 'approved') {
                        $moduleId = $existing->module_id;
                    } else {
                        $assignedModules = $project->modules->filter(function ($module) use ($employeeId) {
                            return $this->moduleAssignedToEmployee($module, $employeeId);
                        });
                        if ($assignedModules->isEmpty()) {
                            return $this->workUpdateError($request, __('Work #:num cannot be submitted because no module is assigned to you in :project.', [
                                'num' => $idx + 1,
                                'project' => $project->project_name,
                            ]));
                        }
                        $module = $assignedModules->firstWhere('id', $moduleId);
                        if (!$module) {
                            return $this->workUpdateError($request, __('Work #:num needs a module assigned to you.', ['num' => $idx + 1]));
                        }
                    }
                    $uploadedFiles = $request->file("tasks.{$idx}.attachments", []);
                    $mergedAttachments = $this->mergeRowAttachments($existing, $t, is_array($uploadedFiles) ? $uploadedFiles : ($uploadedFiles ? [$uploadedFiles] : []));
                    $prepared[] = [
                        'kind' => 'project',
                        'minutes' => $taskMinutes,
                        'project' => $project,
                        'module_id' => $moduleId ?: null,
                        'work_done' => $workDone,
                        'attachments' => $mergedAttachments,
                        'existing' => $existing,
                        'existing_source' => $existingSource,
                    ];
                } else {
                    $title = trim((string) ($t['task_title'] ?? ''));
                    if ($title === '') {
                        return $this->workUpdateError($request, __('Work #:num needs a title.', ['num' => $idx + 1]));
                    }
                    $uploadedFiles = $request->file("tasks.{$idx}.attachments", []);
                    $mergedAttachments = $this->mergeRowAttachments($existing, $t, is_array($uploadedFiles) ? $uploadedFiles : ($uploadedFiles ? [$uploadedFiles] : []));
                    $prepared[] = [
                        'kind' => 'other',
                        'minutes' => $taskMinutes,
                        'title' => $title,
                        'description' => trim((string) ($t['task_description'] ?? '')),
                        'attachments' => $mergedAttachments,
                        'existing' => $existing,
                        'existing_source' => $existingSource,
                    ];
                }
            }

            $approvedMissing = ProjectDailyUpdate::where('employee_id', $employeeId)
                ->whereDate('work_date', $request->work_date)
                ->where('status', 'approved')
                ->when($submittedProjectIds !== [], function ($query) use ($submittedProjectIds) {
                    $query->whereNotIn('id', $submittedProjectIds);
                })
                ->exists();
            if ($approvedMissing) {
                return $this->workUpdateError($request, __('Approved work for this day has to stay in the form.'));
            }

            $touchedProjects = [];
            DB::transaction(function () use ($prepared, $employeeId, $request, &$touchedProjects) {
                $keptProjectIds = [];
                $keptTaskIds = [];
                foreach ($prepared as $row) {
                    $existing = $row['existing'];
                    if ($row['kind'] === 'project') {
                        if ($existing instanceof ProjectDailyUpdate && $existing->status === 'approved') {
                            $keptProjectIds[] = $existing->id;
                            continue;
                        }
                        if ($existing instanceof GeneralDailyTask) {
                            $existing->delete();
                            $existing = null;
                        }
                        if ($existing instanceof ProjectDailyUpdate) {
                            $existing->fill([
                                'project_id' => $row['project']->id,
                                'module_id' => $row['module_id'],
                                'work_done' => $row['work_done'],
                                'hours_worked' => round($row['minutes'] / 60, 2),
                                'attachments' => $row['attachments'],
                            ]);
                            if ($existing->isDirty()) {
                                $existing->save();
                                ProjectActivity::create([
                                    'project_id' => $row['project']->id,
                                    'activity' => 'Daily update edited by ' . Auth::user()->name,
                                    'activity_type' => 'Update Submitted',
                                    'created_by' => Auth::id(),
                                ]);
                            }
                            $keptProjectIds[] = $existing->id;
                        } else {
                            $created = ProjectDailyUpdate::create([
                                'project_id' => $row['project']->id,
                                'employee_id' => $employeeId,
                                'module_id' => $row['module_id'],
                                'work_date' => $request->work_date,
                                'work_done' => $row['work_done'],
                                'hours_worked' => round($row['minutes'] / 60, 2),
                                'status' => 'pending',
                                'attachments' => $row['attachments'],
                            ]);
                            ProjectActivity::create([
                                'project_id' => $row['project']->id,
                                'activity' => 'New daily update submitted by ' . Auth::user()->name,
                                'activity_type' => 'Update Submitted',
                                'created_by' => Auth::id(),
                            ]);
                            $touchedProjects[$row['project']->id] = $row['project'];
                            $keptProjectIds[] = $created->id;
                        }
                    } else {
                        if ($existing instanceof ProjectDailyUpdate && $existing->status !== 'approved') {
                            $existing->delete();
                            $existing = null;
                        }
                        if ($existing instanceof GeneralDailyTask) {
                            $existing->update([
                                'duration' => round($row['minutes'] / 60, 4),
                                'task_title' => $row['title'],
                                'task_description' => $row['description'],
                                'attachments' => $row['attachments'],
                            ]);
                            $keptTaskIds[] = $existing->id;
                        } else {
                            $created = GeneralDailyTask::create([
                                'employee_id' => $employeeId,
                                'project_name' => null,
                                'work_date' => $request->work_date,
                                'duration' => round($row['minutes'] / 60, 4),
                                'task_title' => $row['title'],
                                'task_description' => $row['description'],
                                'attachments' => $row['attachments'],
                            ]);
                            $keptTaskIds[] = $created->id;
                        }
                    }
                }

                $pendingUpdates = ProjectDailyUpdate::where('employee_id', $employeeId)
                    ->whereDate('work_date', $request->work_date)
                    ->where('status', 'pending');
                if ($keptProjectIds !== []) {
                    $pendingUpdates->whereNotIn('id', $keptProjectIds);
                }
                $pendingUpdates->delete();

                $otherTasks = GeneralDailyTask::where('employee_id', $employeeId)
                    ->whereDate('work_date', $request->work_date);
                if ($keptTaskIds !== []) {
                    $otherTasks->whereNotIn('id', $keptTaskIds);
                }
                $otherTasks->delete();
            });

            try {
                $this->notifyProjectTesters($touchedProjects);
            } catch (\Throwable $e) {
                \Log::warning('Project work update notification failed: ' . $e->getMessage());
            }

            $msg = __('Daily work saved. Project rows were sent for approval.');
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => $msg]);
            }

            return redirect()->back()->with('success', $msg);
        }

        $request->validate([
            'project_name' => 'nullable|string|max:255',
            'work_date' => 'required|date',
            'duration' => 'required|numeric|min:0',
            'task_title' => 'required|string|max:255',
            'task_description' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,gif,webp,pdf|max:10240',
        ]);

        $this->ensureAttachmentsColumns();
        $savedAttachments = $this->storeUploadedFiles($request->file('attachments', []));

        GeneralDailyTask::create([
            'employee_id' => $employeeId,
            'project_name' => $request->project_name,
            'work_date' => $request->work_date,
            'duration' => $request->duration,
            'task_title' => $request->task_title,
            'task_description' => trim((string) ($request->task_description ?? '')),
            'attachments' => $savedAttachments ?: null,
        ]);

        return redirect()->back()->with('success', 'General daily task saved successfully.');
    }

    public function update(Request $request, GeneralDailyTask $task)
    {
        $employeeId = Auth::user()->employee->id ?? 0;
        if (Auth::user()->type !== 'company' && !Auth::user()->isTester() && $task->employee_id != $employeeId) {
            abort(403);
        }

        $request->validate([
            'project_name' => 'nullable|string|max:255',
            'work_date' => 'required|date',
            'duration' => 'required|numeric|min:0',
            'task_title' => 'required|string|max:255',
            'task_description' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,gif,webp,pdf|max:10240',
        ]);

        $this->ensureAttachmentsColumns();
        $mergedAttachments = $this->mergeRowAttachments($task, $request->all(), $request->file('attachments', []));

        $task->update([
            'project_name' => $request->project_name,
            'work_date' => $request->work_date,
            'duration' => $request->duration,
            'task_title' => $request->task_title,
            'task_description' => trim((string) ($request->task_description ?? '')),
            'attachments' => $mergedAttachments,
        ]);

        return redirect()->back()->with('success', 'General daily task updated successfully.');
    }

    public function destroy(GeneralDailyTask $task)
    {
        $employeeId = Auth::user()->employee->id ?? 0;
        if (Auth::user()->type !== 'company' && !Auth::user()->isTester() && $task->employee_id != $employeeId) {
            abort(403);
        }

        $task->delete();

        return redirect()->back()->with('success', 'General daily task deleted successfully.');
    }

    private function workedDurationInfoForDate($employeeId, $workDate): array
    {
        AttendanceEmployee::resolvePastSinglePunches();

        $att = AttendanceEmployee::where('employee_id', $employeeId)
            ->where('date', $workDate)
            ->first();

        if (!$att || empty($att->clock_in) || $att->clock_in === '00:00:00') {
            return ['minutes' => 0, 'punched_out' => false];
        }

        $tz = $this->companyTimezone();
        $now = Carbon::now($tz);
        $clockIn = Carbon::parse($att->date . ' ' . substr($att->clock_in, 0, 5) . ':00', $tz);
        $breakMinutes = AttendanceEmployee::workUpdateBreakMinutes($att->date);
        if (empty($att->clock_out) || $att->clock_out === '00:00:00') {
            if ($att->date === $now->toDateString()) {
                $rawMinutes = (int) max(($now->timestamp - $clockIn->timestamp) / 60, 0);
                return [
                    'minutes' => AttendanceEmployee::netWorkUpdateMinutes($rawMinutes, $att->date),
                    'raw_minutes' => $rawMinutes,
                    'break_minutes' => $breakMinutes,
                    'punched_out' => false,
                ];
            }
            return ['minutes' => 0, 'raw_minutes' => 0, 'break_minutes' => $breakMinutes, 'punched_out' => false];
        }

        $clockOut = Carbon::parse($att->date . ' ' . substr($att->clock_out, 0, 5) . ':00', $tz);
        if ($clockOut->timestamp < $clockIn->timestamp) {
            $clockOut->addDay();
        }
        $rawMinutes = (int) (max($clockOut->timestamp - $clockIn->timestamp, 0) / 60);

        return [
            'minutes' => AttendanceEmployee::netWorkUpdateMinutes($rawMinutes, $att->date),
            'raw_minutes' => $rawMinutes,
            'break_minutes' => $breakMinutes,
            'punched_out' => true,
        ];
    }

    private function companyTimezone(): string
    {
        return \App\Models\Utility::getValByName('timezone') ?: config('app.timezone', 'Asia/Kolkata');
    }

    private function workedMinutesForDate($employeeId, $workDate)
    {
        return $this->workedDurationInfoForDate($employeeId, $workDate)['minutes'];
    }

    private function canFileForAnotherEmployee()
    {
        $user = Auth::user();

        return $user->type === 'company' || $user->isTester();
    }

    private function resolveReportEmployeeId(Request $request)
    {
        $user = Auth::user();

        if ($this->canFileForAnotherEmployee() && $request->filled('employee_id')) {
            $employee = Employee::where('id', $request->employee_id)
                ->where('created_by', $user->creatorId())
                ->first();

            return $employee ? $employee->id : null;
        }

        return $user->employee->id ?? null;
    }

    private function loggedEntriesForDate($employeeId, $workDate): array
    {
        $entries = [];

        $projectUpdates = ProjectDailyUpdate::with(['project', 'module'])
            ->where('employee_id', $employeeId)
            ->where('work_date', $workDate)
            ->where('status', '!=', 'rejected')
            ->orderBy('id')
            ->get();
        foreach ($projectUpdates as $update) {
            $entries[] = [
                'id' => $update->id,
                'source' => 'project',
                'project_id' => $update->project_id,
                'module_id' => $update->module_id,
                'project' => $update->project->project_name ?? '',
                'module' => $update->module->module_name ?? '',
                'work_done' => $update->work_done,
                'status' => $update->status,
                'editable' => $update->status !== 'approved',
                'minutes' => (int) round(((float) $update->hours_worked) * 60),
                'attachments' => $this->formatAttachmentsForResponse($update->attachments),
            ];
        }

        $generalTasks = GeneralDailyTask::where('employee_id', $employeeId)
            ->where('work_date', $workDate)
            ->orderBy('id')
            ->get();
        foreach ($generalTasks as $task) {
            $entries[] = [
                'id' => $task->id,
                'source' => 'other',
                'title' => $task->task_title,
                'description' => $task->task_description,
                'editable' => true,
                'minutes' => (int) round(((float) $task->duration) * 60),
                'attachments' => $this->formatAttachmentsForResponse($task->attachments),
            ];
        }

        return $entries;
    }

    private function ensureAttachmentsColumns(): void
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('project_daily_updates') && !\Illuminate\Support\Facades\Schema::hasColumn('project_daily_updates', 'attachments')) {
            \Illuminate\Support\Facades\Schema::table('project_daily_updates', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->json('attachments')->nullable()->after('comment');
            });
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('general_daily_tasks') && !\Illuminate\Support\Facades\Schema::hasColumn('general_daily_tasks', 'attachments')) {
            \Illuminate\Support\Facades\Schema::table('general_daily_tasks', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->json('attachments')->nullable()->after('task_description');
            });
        }
    }

    private function storeUploadedFiles($files): array
    {
        $stored = [];
        if (!is_array($files)) {
            $files = $files ? [$files] : [];
        }
        $subDir = 'uploads/work_updates/' . date('Y-m');
        foreach ($files as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '_', pathinfo($origName, PATHINFO_FILENAME));
            $safeBase = trim(substr($safeBase, 0, 40), '_') ?: 'doc';
            $filename = uniqid('wu_', true) . '_' . $safeBase . '.' . $ext;
            $path = $file->storeAs($subDir, $filename, 'public');
            $stored[] = [
                'name' => $origName,
                'path' => $path,
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ];
        }
        return $stored;
    }

    private function mergeRowAttachments($existing, array $rowInput, $uploadedFiles): ?array
    {
        $kept = [];
        $existingList = ($existing && is_array($existing->attachments)) ? $existing->attachments : [];
        if (!empty($rowInput['keep_attachments_present'])) {
            $keepPaths = array_map('strval', (array) ($rowInput['keep_attachments'] ?? []));
            foreach ($existingList as $item) {
                if (is_array($item) && in_array((string) ($item['path'] ?? ''), $keepPaths, true)) {
                    $kept[] = $item;
                }
            }
        } else {
            $kept = $existingList;
        }
        $newlyStored = $this->storeUploadedFiles($uploadedFiles);
        $merged = array_values(array_merge($kept, $newlyStored));
        return $merged !== [] ? $merged : null;
    }

    private function formatAttachmentsForResponse($attachments): array
    {
        $result = [];
        foreach ((array) ($attachments ?? []) as $item) {
            if (!is_array($item) || empty($item['path'])) {
                continue;
            }
            $result[] = [
                'name' => $item['name'] ?? basename($item['path']),
                'path' => $item['path'],
                'mime' => $item['mime'] ?? '',
                'url'  => asset('storage/' . ltrim($item['path'], '/')),
            ];
        }
        return $result;
    }

    private function loggedMinutesForDate($employeeId, $workDate)
    {
        return (int) array_sum(array_column($this->loggedEntriesForDate($employeeId, $workDate), 'minutes'));
    }

    private function moduleAssignedToEmployee($module, $employeeId): bool
    {
        $ids = array_map('strval', (array) ($module->employee_ids ?? []));

        return in_array((string) $employeeId, $ids, true);
    }

    private function employeeCanLogProject(Project $project, $employeeId): bool
    {
        if ((string) $project->project_lead === (string) $employeeId) {
            return true;
        }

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

    private function notifyProjectTesters(array $projects): void
    {
        if ($projects === []) {
            return;
        }

        $testerDept = \App\Models\Department::where('name', 'Tester')->first();
        $usersToNotify = collect();
        if ($testerDept) {
            $usersToNotify = \App\Models\Employee::where('department_id', $testerDept->id)
                ->with('user')
                ->get()
                ->pluck('user')
                ->filter();
        }

        foreach ($projects as $project) {
            if ($usersToNotify->isNotEmpty()) {
                Notification::send($usersToNotify, new ProjectReportSubmittedNotification($project));
            }
            app(\App\Services\ProjectCompanyNotifier::class)->notifyIfEmployee(
                $project,
                'Work Update',
                Auth::user()->name . ' submitted a work update on ' . $project->project_name
            );
        }
    }

    private function workUpdateError(Request $request, string $message)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }
}
