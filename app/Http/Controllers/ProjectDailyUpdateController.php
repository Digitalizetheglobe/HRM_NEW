<?php

namespace App\Http\Controllers;

use App\Models\ProjectDailyUpdate;
use App\Models\Project;
use App\Models\ProjectModule;
use App\Models\ProjectActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectDailyUpdateController extends Controller
{
    public function store(Request $request, Project $project)
    {
        $request->validate([
            'module_id' => 'required|exists:project_modules,id',
            'work_date' => 'required|date',
            'work_done' => 'required|string',
            'hours_worked' => 'required|numeric|min:0.01',
            'comment' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,gif,webp,pdf|max:10240',
        ]);

        if (\Illuminate\Support\Facades\Schema::hasTable('project_daily_updates') && !\Illuminate\Support\Facades\Schema::hasColumn('project_daily_updates', 'attachments')) {
            \Illuminate\Support\Facades\Schema::table('project_daily_updates', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->json('attachments')->nullable()->after('comment');
            });
        }

        $employeeId = Auth::user()->employee->id ?? null;
        $module = ProjectModule::where('id', $request->module_id)
            ->where('project_id', $project->id)
            ->first();
        $assignedIds = array_map('strval', (array) ($module->employee_ids ?? []));
        if (!$employeeId || !$module || !in_array((string) $employeeId, $assignedIds, true)) {
            return redirect()->back()->with('error', __('This module is not assigned to you.'));
        }

        $savedAttachments = [];
        $subDir = 'uploads/work_updates/' . date('Y-m');
        foreach ((array) $request->file('attachments', []) as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '_', pathinfo($origName, PATHINFO_FILENAME));
            $safeBase = trim(substr($safeBase, 0, 40), '_') ?: 'doc';
            $filename = uniqid('wu_', true) . '_' . $safeBase . '.' . $ext;
            $path = $file->storeAs($subDir, $filename, 'public');
            $savedAttachments[] = [
                'name' => $origName,
                'path' => $path,
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ];
        }

        $update = ProjectDailyUpdate::create([
            'project_id' => $project->id,
            'employee_id' => $employeeId,
            'module_id' => $request->module_id,
            'work_date' => $request->work_date,
            'work_done' => $request->work_done,
            'hours_worked' => $request->hours_worked,
            'comment' => $request->comment,
            'status' => 'pending',
            'attachments' => $savedAttachments ?: null,
        ]);

        ProjectActivity::create([
            'project_id' => $project->id,
            'activity' => 'New daily update submitted by ' . Auth::user()->name,
            'activity_type' => 'Update Submitted',
            'created_by' => Auth::id(),
        ]);

        $testerDept = \App\Models\Department::where('name', 'Tester')->first();
        if ($testerDept) {
            $testers = \App\Models\Employee::where('department_id', $testerDept->id)->with('user')->get();
            $usersToNotify = $testers->pluck('user')->filter();
            if ($usersToNotify->count() > 0) {
                \Illuminate\Support\Facades\Notification::send($usersToNotify, new \App\Notifications\ProjectReportSubmittedNotification($project));
            }
        }

        app(\App\Services\ProjectCompanyNotifier::class)->notifyIfEmployee(
            $project,
            'Work Update',
            Auth::user()->name . ' submitted a work update on ' . $project->project_name
        );

        return redirect()->back()->with('success', 'Daily update submitted successfully and is pending approval.');
    }

    public function approve(ProjectDailyUpdate $update)
    {
        if (!Auth::user()->can('Create Employee') && Auth::user()->type != 'company' && !Auth::user()->isTester()) {
            abort(403);
        }

        $update->update(['status' => 'approved']);

        // Update Project Actual Hours

        $project = $update->project;
        $project->actual_hours += $update->hours_worked;
        $project->save();
        $project->recalculateProgress();

        ProjectActivity::create([
            'project_id' => $project->id,
            'activity' => 'Daily update for ' . $update->work_date . ' approved by ' . Auth::user()->name,
            'activity_type' => 'Update Approved',
            'created_by' => Auth::id(),
        ]);

        if ($update->employee && $update->employee->user) {
            $update->employee->user->notify(new \App\Notifications\ProjectReportApprovalNotification($project));
        }

        app(\App\Services\ProjectCompanyNotifier::class)->notifyIfEmployee(
            $project,
            'Update Approved',
            Auth::user()->name . ' approved a work update on ' . $project->project_name
        );

        return redirect()->back()->with('success', 'Update approved and project progress updated.');
    }

    public function reject(ProjectDailyUpdate $update)
    {
        if (!Auth::user()->can('Create Employee') && Auth::user()->type != 'company' && !Auth::user()->isTester()) {
            abort(403);
        }

        $update->update(['status' => 'rejected']);

        ProjectActivity::create([
            'project_id' => $update->project_id,
            'activity' => 'Daily update for ' . $update->work_date . ' was rejected.',
            'activity_type' => 'Update Rejected',
            'created_by' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Update rejected.');
    }
    public function destroy(ProjectDailyUpdate $update)
    {
        if (Auth::user()->type != 'company' && !Auth::user()->isTester()) {
            abort(403);
        }

        $update->delete();

        return redirect()->back()->with('success', 'Daily update deleted successfully.');
    }
}
