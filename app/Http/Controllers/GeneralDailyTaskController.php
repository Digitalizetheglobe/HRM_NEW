<?php

namespace App\Http\Controllers;

use App\Models\AttendanceEmployee;
use App\Models\Employee;
use App\Models\GeneralDailyTask;
use App\Models\ProjectDailyUpdate;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            ]);
        }

        $clockInFormatted = Carbon::parse($att->clock_in)->format('h:i A');
        if (empty($att->clock_out) || $att->clock_out === '00:00:00') {
            return response()->json([
                'found'     => true,
                'punched_out' => false,
                'clock_in'  => $clockInFormatted,
                'clock_out' => null,
                'hours'     => 0,
                'minutes'   => 0,
                'total_minutes' => 0,
            ]);
        }

        $clockInTs = strtotime($att->date . ' ' . substr($att->clock_in, 0, 5) . ':00');
        $clockOutTs = strtotime($att->date . ' ' . substr($att->clock_out, 0, 5) . ':00');
        if ($clockOutTs < $clockInTs) {
            $clockOutTs += 86400;
        }
        $totalMinutes = (int) (max($clockOutTs - $clockInTs, 0) / 60);
        $loggedMinutes = $this->loggedMinutesForDate($employeeId, $request->work_date);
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
            'logged_minutes'     => $loggedMinutes,
            'remaining_minutes'  => $remainingMinutes,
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
                'total_day_minutes'        => 'required|integer|min:1',
                'tasks'                    => 'required|array|min:1',
                'tasks.*.task_title'       => 'required|string|max:255',
                'tasks.*.task_description' => 'nullable|string',
                'tasks.*.hours'            => 'required|integer|min:0|max:24',
                'tasks.*.minutes'          => 'required|integer|min:0|max:59',
            ]);

            if ($request->work_date > Carbon::today()->toDateString()) {
                $msg = __('A future date is not allowed.');
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['message' => $msg], 422);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }

            $attendanceMinutes = $this->workedMinutesForDate($employeeId, $request->work_date);
            if ($attendanceMinutes <= 0) {
                $msg = __('Punch Out is required before adding a work update. Day duration comes from Punch In and Punch Out.');
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['message' => $msg], 422);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }
            $totalDayMinutes = $attendanceMinutes;
            if ($this->canFileForAnotherEmployee()) {
                $totalDayMinutes = $attendanceMinutes - $this->loggedMinutesForDate($employeeId, $request->work_date);
                if ($totalDayMinutes <= 0) {
                    $msg = __('The daily report for this employee and date is already complete.');
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['message' => $msg], 422);
                    }
                    return redirect()->back()->withInput()->with('error', $msg);
                }
            }
            $tasksTotalMinutes = 0;
            foreach ($request->tasks as $idx => $t) {
                $m = ((int) $t['hours'] * 60) + (int) $t['minutes'];
                if ($m <= 0) {
                    $msg = __('Task #:num duration must be greater than 0 minutes.', ['num' => $idx + 1]);
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['message' => $msg], 422);
                    }
                    return redirect()->back()->withInput()->with('error', $msg);
                }
                $tasksTotalMinutes += $m;
            }

            if ($tasksTotalMinutes !== $totalDayMinutes) {
                $msg = __('Total tasks duration (:tasks mins) must match the Day Time Duration (:day mins).', [
                    'tasks' => $tasksTotalMinutes,
                    'day'   => $totalDayMinutes,
                ]);
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['message' => $msg], 422);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }

            foreach ($request->tasks as $t) {
                $taskMinutes = ((int) $t['hours'] * 60) + (int) $t['minutes'];
                GeneralDailyTask::create([
                    'employee_id'      => $employeeId,
                    'project_name'     => $request->project_name,
                    'work_date'        => $request->work_date,
                    'duration'         => round($taskMinutes / 60, 4),
                    'task_title'       => $t['task_title'],
                    'task_description' => trim((string) ($t['task_description'] ?? '')),
                ]);
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => __('General daily tasks saved successfully.')]);
            }

            return redirect()->back()->with('success', 'General daily tasks saved successfully.');
        }

        $request->validate([
            'project_name' => 'nullable|string|max:255',
            'work_date' => 'required|date',
            'duration' => 'required|numeric|min:0',
            'task_title' => 'required|string|max:255',
            'task_description' => 'nullable|string',
        ]);

        GeneralDailyTask::create([
            'employee_id' => $employeeId,
            'project_name' => $request->project_name,
            'work_date' => $request->work_date,
            'duration' => $request->duration,
            'task_title' => $request->task_title,
            'task_description' => trim((string) ($request->task_description ?? '')),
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
        ]);

        $task->update([
            'project_name' => $request->project_name,
            'work_date' => $request->work_date,
            'duration' => $request->duration,
            'task_title' => $request->task_title,
            'task_description' => trim((string) ($request->task_description ?? '')),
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

    private function workedMinutesForDate($employeeId, $workDate)
    {
        AttendanceEmployee::resolvePastSinglePunches();

        $att = AttendanceEmployee::where('employee_id', $employeeId)
            ->where('date', $workDate)
            ->first();

        if (!$att || empty($att->clock_in) || $att->clock_in === '00:00:00') {
            return 0;
        }
        if (empty($att->clock_out) || $att->clock_out === '00:00:00') {
            return 0;
        }

        $clockInTs = strtotime($att->date . ' ' . substr($att->clock_in, 0, 5) . ':00');
        $clockOutTs = strtotime($att->date . ' ' . substr($att->clock_out, 0, 5) . ':00');
        if ($clockOutTs < $clockInTs) {
            $clockOutTs += 86400;
        }

        return (int) (max($clockOutTs - $clockInTs, 0) / 60);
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

    private function loggedMinutesForDate($employeeId, $workDate)
    {
        $general = (float) GeneralDailyTask::where('employee_id', $employeeId)
            ->where('work_date', $workDate)
            ->sum('duration');
        $project = (float) ProjectDailyUpdate::where('employee_id', $employeeId)
            ->where('work_date', $workDate)
            ->sum('hours_worked');

        return (int) round(($general + $project) * 60);
    }
}
