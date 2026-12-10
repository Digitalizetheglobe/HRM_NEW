<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceEmployee extends Model
{

    const STATUS_PRESENT = 'Present';
    const STATUS_HALF_DAY = 'Half Day';
    const STATUS_EARLY_CLOCK_OUT = 'Early Clock-Out';
    const STATUS_ABSENT = 'Absent';
    const STATUS_SINGLE_PUNCH = 'Single Punch In';
    const REQUIRED_WORKING_HOURS = 8.0; // 8 hours
    const EARLY_LEAVING_HOURS = 5.0; // 5 hours
    const SATURDAY_REQUIRED_WORKING_HOURS = 4.0; // 4 hours
    const SATURDAY_EARLY_LEAVING_HOURS = 3.0; // 3 hours


    protected $fillable = [
        'employee_id',
        'date',
        'status',
        'clock_in',
        'clock_out',
        'late',
        'early_leaving',
        'overtime',
        'total_rest',
        'created_by',
        'clock_in_2',
        'clock_out_2',
    ];

    public function employees()
    {
        return $this->hasOne('App\Models\Employee', 'user_id', 'employee_id');
    }

    public function employee()
    {
        return $this->hasOne('App\Models\Employee', 'id', 'employee_id');
    }

    /**
     * Automatic break deduction for daily work updates:
     * 30 minutes on Saturday, 45 minutes on Monday–Friday (and Sunday).
     */
    public static function workUpdateBreakMinutes(string $date): int
    {
        return \Carbon\Carbon::parse($date)->dayOfWeek === \Carbon\Carbon::SATURDAY ? 30 : 45;
    }

    /**
     * Net minutes required/available for daily work update after automatic break deduction.
     */
    public static function netWorkUpdateMinutes(int $rawMinutes, string $date): int
    {
        if ($rawMinutes <= 0) {
            return 0;
        }

        return max($rawMinutes - self::workUpdateBreakMinutes($date), 0);
    }

    /**
     * Past days with Punch In and no Punch Out are saved as Half Day.
     * Weekday clock out is punch in plus 5 hours. Saturday is plus 3 hours.
     */
    public static function loggedMinutesForEmployeeDate(int $employeeId, string $date): int
    {
        $projectMinutes = 0;
        foreach (\App\Models\ProjectDailyUpdate::where('employee_id', $employeeId)->where('work_date', $date)->get(['hours_worked']) as $u) {
            $projectMinutes += (int) round(((float) $u->hours_worked) * 60);
        }

        $generalMinutes = 0;
        foreach (\App\Models\GeneralDailyTask::where('employee_id', $employeeId)->where('work_date', $date)->get(['duration']) as $t) {
            $generalMinutes += (int) round(((float) $t->duration) * 60);
        }

        return $projectMinutes + $generalMinutes;
    }

    public static function resolvePastSinglePunches()
    {
        $pastPunches = static::where('date', '<', \Carbon\Carbon::today()->format('Y-m-d'))
            ->where(function ($q) {
                $q->whereNull('clock_out')->orWhere('clock_out', '00:00:00');
            })
            ->whereNotNull('clock_in')
            ->where('clock_in', '!=', '00:00:00')
            ->get();

        foreach ($pastPunches as $attendance) {
            $date = $attendance->date;
            $isSaturday = \Carbon\Carbon::parse($date)->dayOfWeek === \Carbon\Carbon::SATURDAY;
            $defaultHalfDayMinutes = $isSaturday ? 180 : 300; // Saturday: 3h, Mon-Fri: 5h
            $loggedMinutes = static::loggedMinutesForEmployeeDate((int) $attendance->employee_id, $date);
            // Missed Punch Out: Half Day; if work update <= default half-day hours use default, else match logged work update duration
            $minutesToAdd = $loggedMinutes > $defaultHalfDayMinutes ? $loggedMinutes : $defaultHalfDayMinutes;
            $clockOut = \Carbon\Carbon::parse($date . ' ' . $attendance->clock_in)->addMinutes($minutesToAdd)->format('H:i:s');

            $attendance->clock_out = $clockOut;
            $attendance->status = self::STATUS_HALF_DAY;

            if (empty($attendance->status_reason)) {
                $attendance->status_reason = $loggedMinutes > 0
                    ? 'Missed Punch Out'
                    : 'Missed Punch Out & No Work Update';
            }

            $attendance->save();
        }
    }

}
