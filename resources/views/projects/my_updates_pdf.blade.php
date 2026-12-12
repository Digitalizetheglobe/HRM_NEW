<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Daily Work Report') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            color: #1e293b;
            font-size: 11px;
            margin: 0;
            padding: 18px 22px;
            line-height: 1.45;
        }
        .header-banner {
            background: #001a3b;
            color: #ffffff;
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-title { font-size: 18px; font-weight: 700; margin: 0 0 3px 0; color: #ffffff; }
        .header-sub { font-size: 10px; color: #cbd5e1; margin: 0; }
        .header-right { text-align: right; vertical-align: middle; }
        .date-pill {
            display: inline-block;
            background: rgba(255,255,255,0.16);
            color: #ffffff;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 700;
        }

        .meta-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        .meta-box td {
            padding: 8px 12px;
            font-size: 10.5px;
            border-right: 1px solid #e2e8f0;
        }
        .meta-box td:last-child { border-right: none; }
        .meta-label { color: #64748b; font-size: 9px; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 2px; }
        .meta-value { color: #0f172a; font-weight: 700; }

        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 16px -8px;
        }
        .summary-card {
            width: 33.33%;
            border: 1px solid #dbeafe;
            background: #eff6ff;
            border-radius: 6px;
            padding: 10px 12px;
        }
        .summary-card.amber { background: #fffbeb; border-color: #fde68a; }
        .summary-card.green { background: #ecfdf5; border-color: #a7f3d0; }
        .summary-card.red { background: #fef2f2; border-color: #fecaca; }
        .summary-label { font-size: 9px; text-transform: uppercase; color: #475569; font-weight: 700; margin-bottom: 3px; }
        .summary-val { font-size: 15px; font-weight: 700; color: #0f172a; }

        .section-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #001a3b;
            margin: 14px 0 8px 0;
            padding-bottom: 4px;
            border-bottom: 2px solid #001a3b;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .data-table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: left;
            padding: 8px 9px;
            border: 1px solid #e2e8f0;
        }
        .data-table td {
            padding: 8px 9px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: 10px;
            color: #334155;
            word-wrap: break-word;
        }
        .data-table tr:nth-child(even) td { background: #fafbfd; }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: 700;
        }
        .badge-general { background: #e0f2fe; color: #0369a1; }
        .badge-project { background: #ede9fe; color: #5b21b6; }
        .badge-approved { background: #d1fae5; color: #065f46; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-rejected { background: #fee2e2; color: #991b1b; }
        .hours-pill {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            padding: 2px 7px;
            border-radius: 4px;
            font-weight: 700;
            white-space: nowrap;
        }
        .total-row td {
            background: #f1f5f9 !important;
            font-weight: 700;
            color: #0f172a;
        }
        .empty-box {
            text-align: center;
            padding: 24px;
            color: #64748b;
            border: 1px dashed #cbd5e1;
            border-radius: 6px;
            background: #f8fafc;
        }
        .footer-note {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            font-size: 9px;
            color: #94a3b8;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $fmtHours = function ($decimal) {
            $mins = (int) round(abs((float) $decimal) * 60);
            $h = intdiv($mins, 60);
            $m = $mins % 60;
            if ($h > 0 && $m > 0) return $h . 'h ' . $m . 'm';
            if ($h > 0) return $h . 'h';
            return $m . 'm';
        };

        $rows = collect();
        foreach ($generalTasks as $task) {
            $rows->push([
                'date'        => $task->work_date,
                'type'        => 'General Task',
                'is_project'  => false,
                'title'       => $task->task_title ?: '-',
                'project'     => $task->project_name ?: '-',
                'description' => $task->task_description ?: '-',
                'hours'       => (float) $task->duration,
                'status'      => 'Logged',
            ]);
        }
        foreach ($updates as $update) {
            $projTitle = $update->project->project_name ?? '-';
            $modTitle = $update->module->module_name ?? null;
            $rows->push([
                'date'        => $update->work_date,
                'type'        => 'Project Work',
                'is_project'  => true,
                'title'       => $modTitle ? ($projTitle . ' — ' . $modTitle) : $projTitle,
                'project'     => $projTitle,
                'description' => $update->work_done ?: '-',
                'hours'       => (float) $update->hours_worked,
                'status'      => ucfirst((string) ($update->status ?: 'pending')),
            ]);
        }
        $rows = $rows->sortBy('date')->values();

        $empName = $employee->name ?? ($user->name ?? '-');
        $deptName = optional(optional($employee)->department)->name ?? '-';
        $desigName = optional(optional($employee)->designation)->name ?? '-';
        $startFmt = $startDate ? \Carbon\Carbon::parse($startDate)->format('d M Y') : '-';
        $endFmt = $endDate ? \Carbon\Carbon::parse($endDate)->format('d M Y') : '-';
        $isOvertime = $remainingHours < 0;
    @endphp

    <div class="header-banner">
        <table class="header-table">
            <tr>
                <td>
                    <div class="header-title">{{ __('My Daily Work Report') }}</div>
                    <div class="header-sub">{{ $companyName }} &bull; {{ __('Work & Time Log Summary') }}</div>
                </td>
                <td class="header-right">
                    <span class="date-pill">{{ $startFmt }} — {{ $endFmt }}</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-box">
        <tr>
            <td style="width:36%;">
                <span class="meta-label">{{ __('Employee Name') }}</span>
                <span class="meta-value">{{ $empName }}</span>
            </td>
            <td style="width:24%;">
                <span class="meta-label">{{ __('Department') }}</span>
                <span class="meta-value">{{ $deptName }}</span>
            </td>
            <td style="width:24%;">
                <span class="meta-label">{{ __('Designation') }}</span>
                <span class="meta-value">{{ $desigName }}</span>
            </td>
            <td style="width:16%;">
                <span class="meta-label">{{ __('Total Entries') }}</span>
                <span class="meta-value">{{ $rows->count() }}</span>
            </td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td class="summary-card">
                <div class="summary-label">{{ __('Total Available Hours') }}</div>
                <div class="summary-val">{{ $fmtHours($totalAvailableHours) }}</div>
            </td>
            <td class="summary-card amber">
                <div class="summary-label">{{ __('Working / Logged Hours') }}</div>
                <div class="summary-val">{{ $fmtHours($totalWorkingHours) }}</div>
            </td>
            <td class="summary-card {{ $isOvertime ? 'red' : 'green' }}">
                <div class="summary-label">{{ $isOvertime ? __('Overtime Hours') : __('Remaining Hours') }}</div>
                <div class="summary-val">{{ ($isOvertime ? '+' : '') . $fmtHours($remainingHours) }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">{{ __('Work Entries') }} ({{ $startFmt }} — {{ $endFmt }})</div>

    @if($rows->count() > 0)
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:13%;">{{ __('Date') }}</th>
                    <th style="width:13%;">{{ __('Type') }}</th>
                    <th style="width:24%;">{{ __('Title / Project') }}</th>
                    <th style="width:31%;">{{ __('Description / Work Done') }}</th>
                    <th style="width:9%;">{{ __('Hours') }}</th>
                    <th style="width:10%;">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                @php
                    $statusLower = strtolower($row['status']);
                    $statusClass = $statusLower === 'approved' || $statusLower === 'logged'
                        ? 'badge-approved'
                        : ($statusLower === 'rejected' ? 'badge-rejected' : 'badge-pending');
                @endphp
                <tr>
                    <td style="white-space:nowrap; font-weight:700;">
                        {{ \Carbon\Carbon::parse($row['date'])->format('d M Y') }}<br>
                        <span style="color:#64748b; font-weight:400; font-size:9px;">{{ \Carbon\Carbon::parse($row['date'])->format('D') }}</span>
                    </td>
                    <td>
                        <span class="badge {{ $row['is_project'] ? 'badge-project' : 'badge-general' }}">
                            {{ $row['type'] }}
                        </span>
                    </td>
                    <td style="font-weight:700; color:#0f172a;">{{ $row['title'] }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td><span class="hours-pill">{{ $fmtHours($row['hours']) }}</span></td>
                    <td><span class="badge {{ $statusClass }}">{{ $row['status'] }}</span></td>
                </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="4" style="text-align:right;">{{ __('Total Logged Hours') }}</td>
                    <td colspan="2">{{ $fmtHours($totalWorkingHours) }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <div class="empty-box">{{ __('No work updates recorded for the selected date range.') }}</div>
    @endif

    <div class="footer-note">
        {{ __('Generated on') }} {{ \Carbon\Carbon::now(\App\Models\Utility::getValByName('timezone') ?: config('app.timezone', 'Asia/Kolkata'))->format('d M Y, h:i A') }}
    </div>
</body>
</html>
