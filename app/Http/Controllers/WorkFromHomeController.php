<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\Termination;
use App\Models\User;
use App\Models\Utility;
use App\Models\WorkFromHome;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class WorkFromHomeController extends Controller
{
    private function ensureTableExists(): void
    {
        if (!Schema::hasTable('work_from_homes')) {
            Schema::create('work_from_homes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('employee_id')->index();
                $table->date('start_date')->index();
                $table->date('end_date')->index();
                $table->text('reason');
                $table->string('status', 20)->default('Pending')->index();
                $table->unsignedBigInteger('action_by')->nullable();
                $table->timestamp('action_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->unsignedBigInteger('created_by')->index();
                $table->timestamps();
            });
        }
    }

    private function canApprove(): bool
    {
        $user = Auth::user();
        return in_array(strtolower($user->type), ['company', 'hr', 'director', 'super admin'], true)
            || $user->can('Edit Attendance')
            || $user->can('Manage Attendance');
    }

    public function index(Request $request)
    {
        $this->ensureTableExists();

        $user = Auth::user();
        $isEmployee = $user->type === 'employee';
        $canApprove = !$isEmployee && $this->canApprove();
        $statusFilter = $request->get('status', 'All');
        $employeeFilter = !$isEmployee ? $request->get('employee_id') : null;
        $fromDate = $request->get('from_date');
        $toDate = $request->get('to_date');

        $applyFilters = function ($q) use ($isEmployee, $user, $employeeFilter, $fromDate, $toDate) {
            if ($isEmployee) {
                $q->where('employee_id', $user->employee->id ?? 0);
            } elseif (!empty($employeeFilter)) {
                $q->where('employee_id', $employeeFilter);
            }

            if (!empty($fromDate) && !empty($toDate)) {
                $q->where('start_date', '<=', $toDate)
                  ->where('end_date', '>=', $fromDate);
            } elseif (!empty($fromDate)) {
                $q->where('end_date', '>=', $fromDate);
            } elseif (!empty($toDate)) {
                $q->where('start_date', '<=', $toDate);
            }
        };

        $query = WorkFromHome::with(['employee', 'actionUser'])
            ->where('created_by', $user->creatorId())
            ->orderByRaw("CASE WHEN status = 'Pending' THEN 0 ELSE 1 END")
            ->orderBy('start_date', 'desc')
            ->orderBy('id', 'desc');

        $applyFilters($query);

        if (in_array($statusFilter, ['Pending', 'Approved', 'Rejected'], true)) {
            $query->where('status', $statusFilter);
        }

        $wfhRequests = $query->get();

        $countsQuery = WorkFromHome::where('created_by', $user->creatorId());
        $applyFilters($countsQuery);
        $allForCounts = $countsQuery->get(['status']);
        $counts = [
            'all'      => $allForCounts->count(),
            'pending'  => $allForCounts->where('status', 'Pending')->count(),
            'approved' => $allForCounts->where('status', 'Approved')->count(),
            'rejected' => $allForCounts->where('status', 'Rejected')->count(),
        ];

        $employees = collect();
        if (!$isEmployee) {
            $terminatedIds = Termination::whereNotNull('employee_id')->pluck('employee_id')->toArray();
            $employees = Employee::where('created_by', $user->creatorId())
                ->whereNotIn('id', $terminatedIds)
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        $wfhProbationBlocked = $isEmployee && $user->employee
            ? EmployeeLeaveBalance::getProbationCap($user->employee, now()) !== null
            : false;

        return view('attendance.wfh', [
            'wfhRequests'         => $wfhRequests,
            'isEmployee'          => $isEmployee,
            'canApprove'          => $canApprove,
            'statusFilter'        => $statusFilter,
            'employeeFilter'      => $employeeFilter,
            'fromDate'            => $fromDate,
            'toDate'              => $toDate,
            'counts'              => $counts,
            'employees'           => $employees,
            'wfhProbationBlocked' => $wfhProbationBlocked,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureTableExists();

        $user = Auth::user();
        $isEmployee = $user->type === 'employee';
        $canAssignDirectly = !$isEmployee && $this->canApprove();

        if ($isEmployee) {
            $employee = $user->employee;
            if (!$employee) {
                return redirect()->back()->with('error', __('Employee profile not found.'));
            }
            if (EmployeeLeaveBalance::getProbationCap($employee, now()) !== null) {
                return redirect()->back()->with('error', __('Employees cannot apply for Work From Home during the first 3 months of joining.'));
            }
            $request->validate([
                'start_date' => 'required|date|after_or_equal:today',
                'end_date'   => 'required|date|after_or_equal:start_date',
                'reason'     => 'required|string|min:3|max:1000',
            ]);
            $employeeId = $employee->id;
            $status = 'Pending';
        } elseif ($canAssignDirectly) {
            $validator = \Validator::make($request->all(), [
                'employee_id' => 'required',
                'start_date'  => 'required|date',
                'end_date'    => 'required|date|after_or_equal:start_date',
                'reason'      => 'required|string|max:1000',
            ]);
            if ($validator->fails()) {
                return redirect()->back()->withInput()->with('error', $validator->errors()->first());
            }

            if ($request->employee_id === 'all') {
                $terminatedIds = Termination::whereNotNull('employee_id')->pluck('employee_id')->toArray();
                $allEmployees = Employee::where('created_by', $user->creatorId())
                    ->whereNotIn('id', $terminatedIds)
                    ->get();

                if ($allEmployees->isEmpty()) {
                    return redirect()->back()->with('error', __('No active employees found.'));
                }

                $existingEmpIds = WorkFromHome::whereIn('employee_id', $allEmployees->pluck('id'))
                    ->whereIn('status', ['Pending', 'Approved'])
                    ->where('start_date', '<=', $request->end_date)
                    ->where('end_date', '>=', $request->start_date)
                    ->pluck('employee_id')
                    ->flip();

                $nowTs = now();
                $rowsToInsert = [];
                $notifyUserIds = [];
                $skippedCount = 0;

                foreach ($allEmployees as $emp) {
                    if ($existingEmpIds->has($emp->id)) {
                        $skippedCount++;
                        continue;
                    }

                    $rowsToInsert[] = [
                        'employee_id' => $emp->id,
                        'start_date'  => $request->start_date,
                        'end_date'    => $request->end_date,
                        'reason'      => trim($request->reason),
                        'status'      => 'Approved',
                        'action_by'   => $user->id,
                        'action_at'   => $nowTs,
                        'created_by'  => $user->creatorId(),
                        'created_at'  => $nowTs,
                        'updated_at'  => $nowTs,
                    ];

                    if ($emp->user_id) {
                        $notifyUserIds[] = $emp->user_id;
                    }
                }

                $assignedCount = count($rowsToInsert);
                if ($assignedCount === 0) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', __('All employees already have a Pending or Approved WFH entry for the selected date range.'));
                }

                WorkFromHome::insert($rowsToInsert);

                if (!empty($notifyUserIds)) {
                    $dateLabel = $request->start_date === $request->end_date
                        ? Carbon::parse($request->start_date)->format('d M Y')
                        : Carbon::parse($request->start_date)->format('d M Y') . ' - ' . Carbon::parse($request->end_date)->format('d M Y');
                    $this->pushNow(
                        $notifyUserIds,
                        'Work From Home Approved',
                        'Your WFH for ' . $dateLabel . ' has been Approved.',
                        [
                            'type' => 'wfh_approved',
                            'url'  => route('attendance.wfh.index'),
                        ]
                    );
                }

                $msg = __(':count employee(s) assigned Work From Home successfully.', ['count' => $assignedCount]);
                if ($skippedCount > 0) {
                    $msg .= ' ' . __('(:skipped skipped due to existing WFH)', ['skipped' => $skippedCount]);
                }

                return redirect()->route('attendance.wfh.index')->with('success', $msg);
            }

            $employee = Employee::where('created_by', $user->creatorId())->findOrFail($request->employee_id);
            $employeeId = $employee->id;
            $status = 'Approved';
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $overlap = WorkFromHome::where('employee_id', $employeeId)
            ->whereIn('status', ['Pending', 'Approved'])
            ->where(function ($q) use ($request) {
                $q->whereBetween('start_date', [$request->start_date, $request->end_date])
                  ->orWhereBetween('end_date', [$request->start_date, $request->end_date])
                  ->orWhere(function ($q2) use ($request) {
                      $q2->where('start_date', '<=', $request->start_date)
                         ->where('end_date', '>=', $request->end_date);
                  });
            })
            ->exists();

        if ($overlap) {
            return redirect()->back()
                ->withInput()
                ->with('error', __('A Pending or Approved WFH entry already exists for the selected date range.'));
        }

        $wfh = WorkFromHome::create([
            'employee_id' => $employeeId,
            'start_date'  => $request->start_date,
            'end_date'    => $request->end_date,
            'reason'      => trim($request->reason),
            'status'      => $status,
            'action_by'   => $status === 'Approved' ? $user->id : null,
            'action_at'   => $status === 'Approved' ? now() : null,
            'created_by'  => $user->creatorId(),
        ]);

        $dateLabel = $wfh->start_date === $wfh->end_date
            ? Carbon::parse($wfh->start_date)->format('d M Y')
            : Carbon::parse($wfh->start_date)->format('d M Y') . ' - ' . Carbon::parse($wfh->end_date)->format('d M Y');
        $targetUrl = route('attendance.wfh.index');
        $employeeName = $employee->full_name ?: $employee->name;

        if ($isEmployee) {
            $this->pushNow(
                $this->approverUserIds((int) $user->creatorId()),
                'Work From Home Request',
                $employeeName . ' requested WFH for ' . $dateLabel . '.',
                [
                    'type' => 'wfh_requested',
                    'url'  => $targetUrl,
                ]
            );

            try {
                $hrEmail = env('HR_NOTIFICATION_EMAIL', 'hr@digitalizetheglobe.com');
                Utility::sendEmailTemplate('leave_status', [$hrEmail], [
                    'leave_email'       => $employee->email ?? '',
                    'leave_status_name' => $employeeName,
                    'leave_status'      => 'WFH Requested',
                    'leave_reason'      => $wfh->reason,
                    'leave_start_date'  => $wfh->start_date,
                    'leave_end_date'    => $wfh->end_date,
                    'total_leave_days'  => Carbon::parse($wfh->start_date)->diffInDays(Carbon::parse($wfh->end_date)) + 1,
                ]);
            } catch (\Throwable $e) {
                \Log::warning('WFH request email failed: ' . $e->getMessage());
            }
        } else {
            // Company directly assigned Approved WFH -> notify employee
            $this->notifyEmployeeWfhStatus($employee, $wfh, 'Approved', $dateLabel, $targetUrl);
        }

        return redirect()->route('attendance.wfh.index')
            ->with('success', $isEmployee
                ? __('Work From Home request submitted successfully.')
                : __('Work From Home assigned and approved successfully.'));
    }

    public function update(Request $request, $id)
    {
        $this->ensureTableExists();

        $user = Auth::user();
        if ($user->type === 'employee' || !$this->canApprove()) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $wfh = WorkFromHome::where('id', $id)
            ->where('created_by', $user->creatorId())
            ->firstOrFail();

        $validator = \Validator::make($request->all(), [
            'employee_id' => 'required|integer',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'reason'      => 'required|string|max:1000',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->withInput()->with('error', $validator->errors()->first());
        }

        $employee = Employee::where('created_by', $user->creatorId())->findOrFail($request->employee_id);

        $overlap = WorkFromHome::where('employee_id', $employee->id)
            ->where('id', '!=', $wfh->id)
            ->whereIn('status', ['Pending', 'Approved'])
            ->where(function ($q) use ($request) {
                $q->whereBetween('start_date', [$request->start_date, $request->end_date])
                  ->orWhereBetween('end_date', [$request->start_date, $request->end_date])
                  ->orWhere(function ($q2) use ($request) {
                      $q2->where('start_date', '<=', $request->start_date)
                         ->where('end_date', '>=', $request->end_date);
                  });
            })
            ->exists();

        if ($overlap && in_array($wfh->status, ['Pending', 'Approved'], true)) {
            return redirect()->back()
                ->withInput()
                ->with('error', __('A Pending or Approved WFH entry already exists for the selected date range.'));
        }

        $wfh->employee_id = $employee->id;
        $wfh->start_date = $request->start_date;
        $wfh->end_date = $request->end_date;
        $wfh->reason = trim($request->reason);
        $wfh->save();

        return redirect()->route('attendance.wfh.index')
            ->with('success', __('Work From Home updated successfully.'));
    }

    public function approve($id)
    {
        $this->ensureTableExists();

        $user = Auth::user();
        if ($user->type === 'employee' || !$this->canApprove()) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $wfh = WorkFromHome::where('id', $id)
            ->where('created_by', $user->creatorId())
            ->firstOrFail();

        if ($wfh->status !== 'Pending') {
            return redirect()->back()->with('error', __('This request has already been processed.'));
        }

        $wfh->status = 'Approved';
        $wfh->action_by = $user->id;
        $wfh->action_at = now();
        $wfh->save();

        $employee = Employee::find($wfh->employee_id);
        $dateLabel = $wfh->start_date === $wfh->end_date
            ? Carbon::parse($wfh->start_date)->format('d M Y')
            : Carbon::parse($wfh->start_date)->format('d M Y') . ' - ' . Carbon::parse($wfh->end_date)->format('d M Y');
        if ($employee) {
            $this->notifyEmployeeWfhStatus($employee, $wfh, 'Approved', $dateLabel, route('attendance.wfh.index'));
        }

        return redirect()->route('attendance.wfh.index')
            ->with('success', __('Work From Home request approved.'));
    }

    public function reject(Request $request, $id)
    {
        $this->ensureTableExists();

        $user = Auth::user();
        if ($user->type === 'employee' || !$this->canApprove()) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $wfh = WorkFromHome::where('id', $id)
            ->where('created_by', $user->creatorId())
            ->firstOrFail();

        if (!in_array($wfh->status, ['Pending', 'Approved'], true)) {
            return redirect()->back()->with('error', __('This request is already rejected.'));
        }

        $wfh->status = 'Rejected';
        $wfh->rejection_reason = trim((string) $request->input('rejection_reason', ''));
        $wfh->action_by = $user->id;
        $wfh->action_at = now();
        $wfh->save();

        $employee = Employee::find($wfh->employee_id);
        $dateLabel = $wfh->start_date === $wfh->end_date
            ? Carbon::parse($wfh->start_date)->format('d M Y')
            : Carbon::parse($wfh->start_date)->format('d M Y') . ' - ' . Carbon::parse($wfh->end_date)->format('d M Y');
        if ($employee) {
            $this->notifyEmployeeWfhStatus($employee, $wfh, 'Rejected', $dateLabel, route('attendance.wfh.index'));
        }

        return redirect()->route('attendance.wfh.index')
            ->with('success', __('Work From Home request rejected.'));
    }

    public function bulkDestroy(Request $request)
    {
        $this->ensureTableExists();

        $user = Auth::user();
        if ($user->type === 'employee' || !$this->canApprove()) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));
        if (empty($ids)) {
            return redirect()->back()->with('error', __('Please select at least one WFH entry to delete.'));
        }

        $deleted = WorkFromHome::where('created_by', $user->creatorId())
            ->whereIn('id', $ids)
            ->delete();

        return redirect()->back()->with('success', __(':count WFH entry/entries deleted successfully.', ['count' => $deleted]));
    }

    public function destroy($id)
    {
        $this->ensureTableExists();

        $user = Auth::user();
        if ($user->type === 'employee' || !$this->canApprove()) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $deleted = WorkFromHome::where('created_by', $user->creatorId())
            ->where('id', $id)
            ->delete();

        if (!$deleted) {
            return redirect()->back()->with('error', __('Work From Home entry not found.'));
        }

        return redirect()->back()->with('success', __('Work From Home entry deleted.'));
    }

    private function notifyEmployeeWfhStatus(Employee $employee, WorkFromHome $wfh, string $status, string $dateLabel, string $targetUrl): void
    {
        $empUserId = $employee->user_id;
        $empEmail = $employee->email;
        $empName = $employee->full_name ?: $employee->name;
        $uArr = [
            'leave_email'       => $empEmail ?? '',
            'leave_status_name' => $empName,
            'leave_status'      => 'WFH ' . $status,
            'leave_reason'      => $wfh->reason,
            'leave_start_date'  => $wfh->start_date,
            'leave_end_date'    => $wfh->end_date,
            'total_leave_days'  => Carbon::parse($wfh->start_date)->diffInDays(Carbon::parse($wfh->end_date)) + 1,
        ];

        if ($empUserId) {
            $this->pushNow(
                [$empUserId],
                'Work From Home ' . $status,
                'Your WFH for ' . $dateLabel . ' has been ' . $status . '.',
                [
                    'type' => 'wfh_' . strtolower($status),
                    'url'  => $targetUrl,
                ]
            );
        }

        try {
            if (!empty($empEmail)) {
                Utility::sendEmailTemplate('leave_status', [$empEmail], $uArr);
            }
        } catch (\Throwable $e) {
            \Log::warning('WFH status email failed: ' . $e->getMessage());
        }
    }

    private function approverUserIds(int $creatorId): array
    {
        return User::where(function ($q) use ($creatorId) {
                $q->where('id', $creatorId)->orWhere('created_by', $creatorId);
            })
            ->whereIn('type', ['company', 'hr', 'director', 'Director'])
            ->pluck('id')
            ->unique()
            ->values()
            ->all();
    }

    private function pushNow(array $userIds, string $title, string $body, array $data): void
    {
        $userIds = array_values(array_unique(array_filter($userIds)));
        if ($userIds === []) {
            return;
        }

        try {
            app(\App\Services\FcmPushService::class)->sendToUsers($userIds, $title, $body, $data);
        } catch (\Throwable $e) {
            \Log::warning('WFH FCM failed: ' . $e->getMessage());
        }

        try {
            $users = User::whereIn('id', $userIds)->get();
            foreach ($users as $notifyUser) {
                $notifyUser->notify(new \App\Notifications\WfhNotification([
                    'title'   => $title,
                    'message' => $body,
                    'url'     => $data['url'] ?? route('attendance.wfh.index'),
                ]));
            }
        } catch (\Throwable $e) {
            \Log::warning('WFH bell notification failed: ' . $e->getMessage());
        }
    }
}

