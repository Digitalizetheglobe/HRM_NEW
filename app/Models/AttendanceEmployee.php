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
     * Past days with Punch In and no Punch Out are saved as Half Day.
     * Weekday clock out is punch in plus 5 hours. Saturday is plus 3 hours.
     */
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
            $dayOfWeek = \Carbon\Carbon::parse($date)->dayOfWeek;
            $hoursToAdd = ($dayOfWeek == \Carbon\Carbon::SATURDAY) ? 3 : 5;
            $clockOut = \Carbon\Carbon::parse($date . ' ' . $attendance->clock_in)->addHours($hoursToAdd)->format('H:i:s');

            $attendance->clock_out = $clockOut;
            $attendance->status = self::STATUS_HALF_DAY;

            if (empty($attendance->status_reason)) {
                $hasWorkUpdate = \App\Models\ProjectDailyUpdate::where('employee_id', $attendance->employee_id)
                    ->where('work_date', $date)->exists()
                    || \App\Models\GeneralDailyTask::where('employee_id', $attendance->employee_id)
                    ->where('work_date', $date)->exists();

                $attendance->status_reason = $hasWorkUpdate
                    ? 'Missed Punch Out'
                    : 'Missed Punch Out & No Work Update';
            }

            $attendance->save();
        }
    }

}
