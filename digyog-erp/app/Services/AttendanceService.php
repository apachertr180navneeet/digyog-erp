<?php

namespace App\Services;

use App\Http\Controllers\AttendanceController;
use App\Models\AttendanceAuditLog;
use App\Models\AttendanceBreak;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceDay;
use App\Models\AttendanceSession;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const STATUSES = ['Present', 'Half Day', 'Absent', 'Leave', 'Holiday'];

    public const SCENARIOS = [
        'Forgot Check-In' => 'Employee forgot to check in on arrival',
        'Forgot Check-Out' => 'Employee forgot to check out at end of shift',
        'Forgot Both Check-In & Check-Out' => 'Employee forgot both check-in and check-out',
        'App / Internet Issue' => 'Reached office but mobile app/internet was not working',
        'Remote / Official Visit' => 'Working remotely or on an approved official visit',
        'Time Correction' => 'Incorrect attendance time needs correction',
    ];

    public function isPayrollLockedForDate(string $date): bool
    {
        $dt = Carbon::parse($date);
        return DB::table('payroll_runs')
            ->where('month', $dt->month)
            ->where('year', $dt->year)
            ->where('status', 'Locked')
            ->exists();
    }

    /**
     * Parse IST H:i times into UTC Carbon instances and validate Check-Out > Check-In.
     *
     * @return array{check_in_utc: ?Carbon, check_out_utc: ?Carbon, crosses_midnight: bool, gross_minutes: int}
     */
    public function parseAndValidateTimes(
        string $date,
        ?string $checkInHm,
        ?string $checkOutHm,
        bool $allowOvernight = false
    ): array {
        $checkInIst = $checkInHm ? Carbon::createFromFormat('Y-m-d H:i', "{$date} {$checkInHm}", 'Asia/Kolkata') : null;
        $checkOutIst = $checkOutHm ? Carbon::createFromFormat('Y-m-d H:i', "{$date} {$checkOutHm}", 'Asia/Kolkata') : null;
        $crossesMidnight = false;

        if ($checkInIst && $checkOutIst) {
            if ($checkOutIst->lessThanOrEqualTo($checkInIst)) {
                if ($allowOvernight) {
                    $checkOutIst->addDay();
                    $crossesMidnight = true;
                } else {
                    throw ValidationException::withMessages([
                        'check_out_time' => 'Check-Out time must be later than Check-In time (enable Overnight Shift if crossing midnight).',
                    ]);
                }
            }
        }

        $grossMinutes = ($checkInIst && $checkOutIst)
            ? max(1, (int) $checkInIst->diffInMinutes($checkOutIst))
            : 0;

        return [
            'check_in_utc' => $checkInIst?->copy()->setTimezone('UTC'),
            'check_out_utc' => $checkOutIst?->copy()->setTimezone('UTC'),
            'crosses_midnight' => $crossesMidnight,
            'gross_minutes' => $grossMinutes,
        ];
    }

    public function createManualAttendance(array $data, int $actorUserId, string $source = 'Manual'): AttendanceDay
    {
        $employeeId = (int) $data['employee_id'];
        $date = $data['attendance_date'];

        if ($this->isPayrollLockedForDate($date)) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Payroll for this month is finalized and locked. Unauthorized changes are blocked.',
            ]);
        }

        if (AttendanceDay::where('employee_id', $employeeId)->where('attendance_date', $date)->exists()) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Attendance record already exists for this employee on ' . Carbon::parse($date)->format('d-m-Y') . '. Edit the existing record instead.',
            ]);
        }

        $times = $this->parseAndValidateTimes(
            $date,
            $data['check_in_time'] ?? null,
            $data['check_out_time'] ?? null,
            (bool) ($data['allow_overnight'] ?? false)
        );

        $breakMinutes = (int) ($data['break_minutes'] ?? 0);
        if ($times['gross_minutes'] > 0 && $breakMinutes > $times['gross_minutes']) {
            throw ValidationException::withMessages([
                'break_minutes' => 'Break duration cannot exceed total worked duration.',
            ]);
        }

        return DB::transaction(function () use ($data, $employeeId, $date, $times, $breakMinutes, $actorUserId, $source) {
            $nowUtc = Carbon::now('UTC');
            $policy = AttendanceController::getPolicy();
            $checkInIst = $times['check_in_utc']?->copy()->setTimezone('Asia/Kolkata');
            $isLate = $checkInIst ? ($checkInIst->format('H:i') > $policy['late_after']) : false;
            $checkOutIst = $times['check_out_utc']?->copy()->setTimezone('Asia/Kolkata');
            $isEarly = $checkOutIst ? ($checkOutIst->format('H:i') < $policy['shift_end']) : false;
            $netMinutes = max(0, $times['gross_minutes'] - $breakMinutes);

            $day = AttendanceDay::create([
                'employee_id' => $employeeId,
                'attendance_date' => $date,
                'status' => $data['status'],
                'gross_minutes' => $times['gross_minutes'],
                'break_minutes' => $breakMinutes,
                'net_minutes' => $netMinutes,
                'is_late' => $isLate && in_array($data['status'], ['Present', 'Half Day'], true),
                'is_early_departure' => $isEarly && in_array($data['status'], ['Present', 'Half Day'], true),
                'missing_checkout' => $times['check_in_utc'] !== null && $times['check_out_utc'] === null,
                'crosses_midnight' => $times['crosses_midnight'],
                'entry_type' => 'MANUAL ENTRY',
                'source' => $source,
                'remarks' => trim($data['reason']),
                'updated_by' => $actorUserId,
            ]);

            if ($times['check_in_utc']) {
                $session = AttendanceSession::create([
                    'attendance_day_id' => $day->id,
                    'employee_id' => $employeeId,
                    'checked_in_at' => $times['check_in_utc'],
                    'checked_out_at' => $times['check_out_utc'],
                    'duration_minutes' => $times['gross_minutes'],
                    'source' => $source,
                ]);

                if ($breakMinutes > 0) {
                    AttendanceBreak::create([
                        'attendance_session_id' => $session->id,
                        'employee_id' => $employeeId,
                        'break_type' => 'Manual',
                        'started_at' => $times['check_in_utc'],
                        'ended_at' => $times['check_in_utc']->copy()->addMinutes($breakMinutes),
                        'duration_minutes' => $breakMinutes,
                    ]);
                }

                // Recalculate totals using shared AttendanceController engine, then preserve explicit status
                AttendanceController::recalculateDay($day->id, $nowUtc, false);
                $day->refresh();
                if ($day->status !== $data['status']) {
                    $day->update(['status' => $data['status']]);
                }
            }

            AttendanceAuditLog::create([
                'attendance_day_id' => $day->id,
                'employee_id' => $employeeId,
                'attendance_date' => $date,
                'previous_check_in' => null,
                'previous_check_out' => null,
                'previous_status' => null,
                'previous_break_minutes' => 0,
                'updated_check_in' => $times['check_in_utc'],
                'updated_check_out' => $times['check_out_utc'],
                'updated_status' => $data['status'],
                'updated_break_minutes' => $breakMinutes,
                'updated_by' => $actorUserId,
                'reason' => trim($data['reason']),
                'source' => $source,
                'action_type' => 'Manual Entry',
            ]);

            $this->syncUnlockedPayrollForMonth($employeeId, $date);

            if (in_array($data['status'], ['Present', 'Late', 'Half Day'], true)) {
                $this->backfillMissedDaysAsLeave($employeeId, $date);
            }
            $dObj = Carbon::parse($date, 'Asia/Kolkata');
            $this->applySandwichRuleForRange(
                $employeeId,
                $dObj->copy()->subDays(2)->toDateString(),
                $dObj->copy()->addDays(2)->toDateString()
            );

            \App\Http\Controllers\LeaveController::ensureEmployeeBalancesForYear($employeeId, $dObj->year);

            return $day->fresh();
        });
    }

    public function updateAttendance(
        int $dayId,
        array $data,
        int $actorUserId,
        string $source = 'Manual',
        string $actionType = 'Correction'
    ): AttendanceDay {
        $day = AttendanceDay::with(['sessions.breaks'])->findOrFail($dayId);

        if ($this->isPayrollLockedForDate($day->attendance_date)) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Payroll for this month is finalized and locked. Modifications are not allowed.',
            ]);
        }

        $times = $this->parseAndValidateTimes(
            $day->attendance_date,
            $data['check_in_time'] ?? null,
            $data['check_out_time'] ?? null,
            (bool) ($data['allow_overnight'] ?? false)
        );

        $breakMinutes = (int) ($data['break_minutes'] ?? 0);
        if ($times['gross_minutes'] > 0 && $breakMinutes > $times['gross_minutes']) {
            throw ValidationException::withMessages([
                'break_minutes' => 'Break duration cannot exceed total worked duration.',
            ]);
        }

        return DB::transaction(function () use ($day, $data, $times, $breakMinutes, $actorUserId, $source, $actionType) {
            $nowUtc = Carbon::now('UTC');
            $firstSession = $day->sessions->sortBy('id')->first();
            $lastSession = $day->sessions->sortByDesc('id')->first();
            $prevCheckIn = $firstSession?->checked_in_at;
            $prevCheckOut = $lastSession?->checked_out_at;
            $prevStatus = $day->status;
            $prevBreak = (int) $day->break_minutes;

            // Replace existing sessions/breaks with the corrected consolidated record
            foreach ($day->sessions as $s) {
                AttendanceBreak::where('attendance_session_id', $s->id)->delete();
            }
            AttendanceSession::where('attendance_day_id', $day->id)->delete();

            if ($times['check_in_utc']) {
                $session = AttendanceSession::create([
                    'attendance_day_id' => $day->id,
                    'employee_id' => $day->employee_id,
                    'checked_in_at' => $times['check_in_utc'],
                    'checked_out_at' => $times['check_out_utc'],
                    'duration_minutes' => $times['gross_minutes'],
                    'source' => $source,
                ]);

                if ($breakMinutes > 0) {
                    AttendanceBreak::create([
                        'attendance_session_id' => $session->id,
                        'employee_id' => $day->employee_id,
                        'break_type' => 'Manual',
                        'started_at' => $times['check_in_utc'],
                        'ended_at' => $times['check_in_utc']->copy()->addMinutes($breakMinutes),
                        'duration_minutes' => $breakMinutes,
                    ]);
                }

                AttendanceController::recalculateDay($day->id, $nowUtc, false);
            } else {
                $day->update([
                    'gross_minutes' => 0,
                    'break_minutes' => $breakMinutes,
                    'net_minutes' => 0,
                ]);
            }

            $policy = AttendanceController::getPolicy();
            $checkInIst = $times['check_in_utc']?->copy()->setTimezone('Asia/Kolkata');
            $checkOutIst = $times['check_out_utc']?->copy()->setTimezone('Asia/Kolkata');

            $day->update([
                'status' => $data['status'],
                'is_late' => $checkInIst ? ($checkInIst->format('H:i') > $policy['late_after']) : false,
                'is_early_departure' => $checkOutIst ? ($checkOutIst->format('H:i') < $policy['shift_end']) : false,
                'missing_checkout' => $times['check_in_utc'] !== null && $times['check_out_utc'] === null,
                'crosses_midnight' => $times['crosses_midnight'],
                'entry_type' => 'CORRECTED',
                'source' => $source,
                'remarks' => trim($data['reason']),
                'updated_by' => $actorUserId,
            ]);

            AttendanceAuditLog::create([
                'attendance_day_id' => $day->id,
                'employee_id' => $day->employee_id,
                'attendance_date' => $day->attendance_date,
                'previous_check_in' => $prevCheckIn,
                'previous_check_out' => $prevCheckOut,
                'previous_status' => $prevStatus,
                'previous_break_minutes' => $prevBreak,
                'updated_check_in' => $times['check_in_utc'],
                'updated_check_out' => $times['check_out_utc'],
                'updated_status' => $data['status'],
                'updated_break_minutes' => $breakMinutes,
                'updated_by' => $actorUserId,
                'reason' => trim($data['reason']),
                'source' => $source,
                'action_type' => $actionType,
            ]);

            \App\Http\Controllers\LeaveController::ensureEmployeeBalancesForYear((int) $day->employee_id, Carbon::parse($day->attendance_date)->year);

            $dObj = Carbon::parse($day->attendance_date, 'Asia/Kolkata');
            $this->applySandwichRuleForRange(
                (int) $day->employee_id,
                $dObj->copy()->subDays(2)->toDateString(),
                $dObj->copy()->addDays(2)->toDateString()
            );

            $this->syncUnlockedPayrollForMonth($day->employee_id, $day->attendance_date);

            return $day->fresh();
        });
    }

    public function submitCorrectionRequest(int $employeeId, array $data): AttendanceCorrection
    {
        $date = $data['attendance_date'];
        if ($this->isPayrollLockedForDate($date)) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Payroll for this month is finalized and locked. Requests cannot be submitted.',
            ]);
        }

        $times = $this->parseAndValidateTimes(
            $date,
            $data['requested_check_in_time'] ?? null,
            $data['requested_check_out_time'] ?? null,
            (bool) ($data['allow_overnight'] ?? false)
        );

        $correction = AttendanceCorrection::create([
            'employee_id' => $employeeId,
            'attendance_date' => $date,
            'issue_type' => $data['issue_type'],
            'requested_status' => $data['requested_status'] ?? 'Present',
            'requested_check_in' => $times['check_in_utc'],
            'requested_check_out' => $times['check_out_utc'],
            'requested_break_minutes' => (int) ($data['requested_break_minutes'] ?? 0),
            'reason' => trim($data['reason']),
            'status' => 'Pending',
        ]);

        // Notify Admin & HR users
        $emp = DB::table('employees')->where('id', $employeeId)->first();
        $empName = $emp ? "{$emp->first_name} {$emp->last_name} ({$emp->employee_code})" : "Employee #{$employeeId}";
        $approvers = DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->whereIn('roles.slug', ['admin', 'hr'])
            ->where('users.is_active', true)
            ->pluck('users.id');

        $now = now();
        foreach ($approvers as $uid) {
            DB::table('app_notifications')->insert([
                'user_id' => $uid,
                'category' => 'Attendance',
                'title' => 'New Attendance Request',
                'message' => "{$empName} submitted a {$data['issue_type']} request for " . Carbon::parse($date)->format('d-m-Y') . '.',
                'link_url' => route('attendance.requests.show', $correction->id),
                'is_read' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $correction;
    }

    public function approveCorrectionRequest(int $requestId, int $reviewerId, ?string $comment = null): AttendanceCorrection
    {
        $req = AttendanceCorrection::findOrFail($requestId);
        if ($req->status !== 'Pending') {
            throw ValidationException::withMessages([
                'status' => 'This attendance request has already been processed.',
            ]);
        }

        if ($this->isPayrollLockedForDate($req->attendance_date)) {
            throw ValidationException::withMessages([
                'attendance_date' => 'Payroll for this month is finalized and locked. Cannot approve request.',
            ]);
        }

        return DB::transaction(function () use ($req, $reviewerId, $comment) {
            $checkInHm = $req->requested_check_in
                ? Carbon::parse($req->requested_check_in, 'UTC')->setTimezone('Asia/Kolkata')->format('H:i')
                : null;
            $checkOutHm = $req->requested_check_out
                ? Carbon::parse($req->requested_check_out, 'UTC')->setTimezone('Asia/Kolkata')->format('H:i')
                : null;
            $allowOvernight = $req->requested_check_in && $req->requested_check_out
                && Carbon::parse($req->requested_check_out, 'UTC')->setTimezone('Asia/Kolkata')->toDateString()
                !== Carbon::parse($req->requested_check_in, 'UTC')->setTimezone('Asia/Kolkata')->toDateString();

            $payload = [
                'employee_id' => $req->employee_id,
                'attendance_date' => $req->attendance_date,
                'check_in_time' => $checkInHm,
                'check_out_time' => $checkOutHm,
                'break_minutes' => (int) ($req->requested_break_minutes ?? 0),
                'status' => $req->requested_status ?: 'Present',
                'reason' => $comment ? "{$req->reason} (Approved: {$comment})" : $req->reason,
                'allow_overnight' => $allowOvernight,
            ];

            $existing = AttendanceDay::where('employee_id', $req->employee_id)
                ->where('attendance_date', $req->attendance_date)
                ->first();

            if ($existing) {
                $this->updateAttendance($existing->id, $payload, $reviewerId, 'Approved Request', 'Approved Request');
            } else {
                $this->createManualAttendance($payload, $reviewerId, 'Approved Request');
            }

            $req->update([
                'status' => 'Approved',
                'reviewed_by' => $reviewerId,
                'review_comment' => $comment,
                'reviewed_at' => Carbon::now('UTC'),
            ]);

            $this->notifyEmployee($req->employee_id, 'Attendance Request Approved',
                'Your attendance request for ' . Carbon::parse($req->attendance_date)->format('d-m-Y') . ' has been approved.',
                route('attendance.requests.show', $req->id));

            return $req->fresh();
        });
    }

    public function rejectCorrectionRequest(int $requestId, int $reviewerId, string $comment): AttendanceCorrection
    {
        $req = AttendanceCorrection::findOrFail($requestId);
        if ($req->status !== 'Pending') {
            throw ValidationException::withMessages([
                'status' => 'This attendance request has already been processed.',
            ]);
        }

        $req->update([
            'status' => 'Rejected',
            'reviewed_by' => $reviewerId,
            'review_comment' => trim($comment),
            'reviewed_at' => Carbon::now('UTC'),
        ]);

        $this->notifyEmployee($req->employee_id, 'Attendance Request Rejected',
            'Your attendance request for ' . Carbon::parse($req->attendance_date)->format('d-m-Y') . " was rejected: {$comment}",
            route('attendance.requests.show', $req->id));

        return $req->fresh();
    }

    /**
     * Build monthly calendar map keyed by Y-m-d, merging attendance_days with approved & pending leave_requests.
     */
    public function getCalendarDataForEmployee(int $employeeId, int $year, int $month)
    {
        $records = AttendanceDay::with('sessions')
            ->where('employee_id', $employeeId)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->attendance_date)->toDateString());

        $monthStart = Carbon::create($year, $month, 1)->toDateString();
        $monthEnd = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $approvedLeaves = DB::table('leave_requests')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->where('leave_requests.employee_id', $employeeId)
            ->where('leave_requests.stage', 'Final Approved')
            ->where('leave_requests.from_date', '<=', $monthEnd)
            ->where('leave_requests.to_date', '>=', $monthStart)
            ->select('leave_requests.*', 'leave_types.name as leave_type_name', 'leave_types.code as leave_code')
            ->get();

        foreach ($approvedLeaves as $lv) {
            $cursor = Carbon::parse($lv->from_date)->max(Carbon::parse($monthStart));
            $end = Carbon::parse($lv->to_date)->min(Carbon::parse($monthEnd));
            $label = $lv->leave_type_name . ' (' . $lv->leave_code . ')';
            $lvStatus = $lv->day_part === 'Full Day' ? 'Leave' : 'Half Day';

            while ($cursor->lte($end)) {
                $dStr = $cursor->toDateString();
                if (!$records->has($dStr)) {
                    $records->put($dStr, (object) [
                        'id' => null,
                        'attendance_date' => $dStr,
                        'status' => $lvStatus,
                        'net_minutes' => 0,
                        'entry_type' => 'Auto',
                        'leave_label' => $label,
                    ]);
                } else {
                    $existing = $records->get($dStr);
                    if (
                        in_array($existing->status, ['Absent', 'Leave', 'On Leave'], true)
                        || ((int) $existing->net_minutes === 0 && !in_array($existing->status, ['Present', 'Late', 'Holiday', 'Weekly Off'], true))
                    ) {
                        $existing->status = $lvStatus;
                    }
                    $existing->leave_label = $label;
                    $records->put($dStr, $existing);
                }
                $cursor->addDay();
            }
        }

        $pendingLeaves = DB::table('leave_requests')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->where('leave_requests.employee_id', $employeeId)
            ->whereIn('leave_requests.stage', ['Manager Pending', 'HR Pending'])
            ->where('leave_requests.from_date', '<=', $monthEnd)
            ->where('leave_requests.to_date', '>=', $monthStart)
            ->select('leave_requests.*', 'leave_types.name as leave_type_name', 'leave_types.code as leave_code')
            ->get();

        foreach ($pendingLeaves as $lv) {
            $cursor = Carbon::parse($lv->from_date)->max(Carbon::parse($monthStart));
            $end = Carbon::parse($lv->to_date)->min(Carbon::parse($monthEnd));
            $pLabel = $lv->leave_type_name . ' (' . $lv->leave_code . ') • ' . $lv->stage;

            while ($cursor->lte($end)) {
                $dStr = $cursor->toDateString();
                if (!$records->has($dStr)) {
                    $records->put($dStr, (object) [
                        'id' => null,
                        'attendance_date' => $dStr,
                        'status' => 'Pending Leave',
                        'net_minutes' => 0,
                        'entry_type' => 'Auto',
                        'leave_label' => $pLabel,
                    ]);
                }
                $cursor->addDay();
            }
        }

        // Annotate / show Sandwich Sundays (Saturday + Monday off => Sunday pay deducted)
        $cursor = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Kolkata');
        $endOfMonth = $cursor->copy()->endOfMonth();
        while ($cursor->lte($endOfMonth)) {
            if ($cursor->isSunday()) {
                $sunStr = $cursor->toDateString();
                $satStr = $cursor->copy()->subDay()->toDateString();
                $monStr = $cursor->copy()->addDay()->toDateString();
                $existing = $records->get($sunStr);
                if ($existing && ($existing->source ?? null) === 'Sandwich Rule') {
                    $existing->leave_label = 'Sandwich (Sat & Mon off)';
                    $records->put($sunStr, $existing);
                } elseif (
                    $this->isDateOffForSandwich($employeeId, $satStr)
                    && $this->isDateOffForSandwich($employeeId, $monStr)
                ) {
                    if (!$existing) {
                        $records->put($sunStr, (object) [
                            'id' => null,
                            'attendance_date' => $sunStr,
                            'status' => 'Absent',
                            'net_minutes' => 0,
                            'entry_type' => 'Auto',
                            'source' => 'Sandwich Rule',
                            'leave_label' => 'Sandwich (Sat & Mon off)',
                        ]);
                    } elseif (!in_array($existing->status, ['Present', 'Late'], true) && (int) ($existing->net_minutes ?? 0) === 0) {
                        $existing->status = 'Absent';
                        $existing->leave_label = 'Sandwich (Sat & Mon off)';
                        $records->put($sunStr, $existing);
                    }
                }
            }
            $cursor->addDay();
        }

        return $records;
    }

    /**
     * Returns true when the employee is off/absent/on full-day leave on $dateStr.
     */
    public function isDateOffForSandwich(int $employeeId, string $dateStr): bool
    {
        $day = DB::table('attendance_days')
            ->where('employee_id', $employeeId)
            ->where('attendance_date', $dateStr)
            ->first(['status', 'net_minutes']);

        if ($day) {
            if (in_array($day->status, ['Absent', 'Leave', 'On Leave'], true)) {
                return true;
            }
            if (in_array($day->status, ['Present', 'Late', 'Half Day', 'Holiday', 'Weekly Off'], true)) {
                return false;
            }
        }

        return DB::table('leave_requests')
            ->where('employee_id', $employeeId)
            ->where('stage', 'Final Approved')
            ->where('day_part', 'Full Day')
            ->where('from_date', '<=', $dateStr)
            ->where('to_date', '>=', $dateStr)
            ->exists();
    }

    /**
     * Enforce Sandwich Leave Rule across [$startDate, $endDate]:
     * If Saturday and Monday are both off/absent/leave, mark the Sunday in between as Absent
     * (0 payable days -> Sunday pay deducted). Reverses auto-sandwich rows if broken.
     */
    public function applySandwichRuleForRange(int $employeeId, string $startDate, string $endDate): array
    {
        $cursor = Carbon::parse($startDate, 'Asia/Kolkata')->startOfDay();
        $end = Carbon::parse($endDate, 'Asia/Kolkata')->startOfDay();
        $now = now();
        $changedMonths = [];
        $touchedSundays = [];

        while ($cursor->lte($end)) {
            if ($cursor->isSunday()) {
                $sunStr = $cursor->toDateString();
                $satStr = $cursor->copy()->subDay()->toDateString();
                $monStr = $cursor->copy()->addDay()->toDateString();

                $isSandwich = $this->isDateOffForSandwich($employeeId, $satStr)
                    && $this->isDateOffForSandwich($employeeId, $monStr);

                $existing = DB::table('attendance_days')
                    ->where('employee_id', $employeeId)
                    ->where('attendance_date', $sunStr)
                    ->first();

                if ($isSandwich) {
                    if (!$existing) {
                        DB::table('attendance_days')->insert([
                            'employee_id' => $employeeId,
                            'attendance_date' => $sunStr,
                            'status' => 'Absent',
                            'gross_minutes' => 0,
                            'break_minutes' => 0,
                            'net_minutes' => 0,
                            'is_late' => false,
                            'is_early_departure' => false,
                            'missing_checkout' => false,
                            'crosses_midnight' => false,
                            'entry_type' => 'Auto',
                            'source' => 'Sandwich Rule',
                            'remarks' => "Sunday pay deducted (Sandwich Rule: {$satStr} & {$monStr} off)",
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        $changedMonths[$cursor->format('Y-m')] = $sunStr;
                        $touchedSundays[] = $sunStr;
                    } elseif (
                        $existing->status !== 'Absent'
                        && !in_array($existing->status, ['Present', 'Late'], true)
                        && (int) $existing->net_minutes === 0
                    ) {
                        DB::table('attendance_days')->where('id', $existing->id)->update([
                            'status' => 'Absent',
                            'source' => 'Sandwich Rule',
                            'remarks' => "Sunday pay deducted (Sandwich Rule: {$satStr} & {$monStr} off)",
                            'updated_at' => $now,
                        ]);
                        $changedMonths[$cursor->format('Y-m')] = $sunStr;
                        $touchedSundays[] = $sunStr;
                    }
                } elseif (
                    $existing
                    && $existing->source === 'Sandwich Rule'
                    && (int) $existing->net_minutes === 0
                    && !DB::table('attendance_sessions')->where('attendance_day_id', $existing->id)->exists()
                ) {
                    DB::table('attendance_days')->where('id', $existing->id)->delete();
                    $changedMonths[$cursor->format('Y-m')] = $sunStr;
                    $touchedSundays[] = $sunStr;
                }
            }

            $cursor->addDay();
        }

        foreach ($changedMonths as $sampleDate) {
            $this->syncUnlockedPayrollForMonth($employeeId, $sampleDate);
        }

        return $touchedSundays;
    }

    /**
     * When an employee logs attendance on $newAttendanceDate, automatically mark any skipped
     * working days since their previous attendance day as Leave (source = 'Auto Leave'),
     * skipping Sundays, public holidays, existing attendance rows, and pending/approved leaves.
     * Also evaluates the Sandwich Rule for any affected Sunday and recalculates leave balances.
     */
    public function backfillMissedDaysAsLeave(int $employeeId, string $newAttendanceDate): array
    {
        $newDate = Carbon::parse($newAttendanceDate, 'Asia/Kolkata')->startOfDay();

        $prevDateStr = DB::table('attendance_days')
            ->where('employee_id', $employeeId)
            ->where('attendance_date', '<', $newDate->toDateString())
            ->orderByDesc('attendance_date')
            ->value('attendance_date');

        if (!$prevDateStr) {
            return [];
        }

        $prevDate = Carbon::parse($prevDateStr, 'Asia/Kolkata')->startOfDay();
        $minStart = $newDate->copy()->subDays(60);
        if ($prevDate->lt($minStart)) {
            $prevDate = $minStart;
        }

        $joiningDateStr = DB::table('employees')->where('id', $employeeId)->value('joining_date');
        if ($joiningDateStr) {
            $joinDate = Carbon::parse($joiningDateStr, 'Asia/Kolkata')->startOfDay();
            if ($prevDate->lt($joinDate)) {
                $prevDate = $joinDate->copy()->subDay();
            }
        }

        $rangeStart = $prevDate->copy()->addDay();
        $rangeEnd = $newDate->copy()->subDay();
        if ($rangeStart->gt($rangeEnd)) {
            return [];
        }

        $holidays = DB::table('public_holidays')
            ->whereBetween('holiday_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->pluck('holiday_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip()
            ->all();

        $existingDates = DB::table('attendance_days')
            ->where('employee_id', $employeeId)
            ->whereBetween('attendance_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->pluck('attendance_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip()
            ->all();

        $leaveRanges = DB::table('leave_requests')
            ->where('employee_id', $employeeId)
            ->whereIn('stage', ['Manager Pending', 'HR Pending', 'Final Approved'])
            ->where('from_date', '<=', $rangeEnd->toDateString())
            ->where('to_date', '>=', $rangeStart->toDateString())
            ->get(['from_date', 'to_date']);

        $leaveDateMap = [];
        foreach ($leaveRanges as $lr) {
            $lc = Carbon::parse($lr->from_date)->startOfDay()->max($rangeStart);
            $le = Carbon::parse($lr->to_date)->startOfDay()->min($rangeEnd);
            while ($lc->lte($le)) {
                $leaveDateMap[$lc->toDateString()] = true;
                $lc->addDay();
            }
        }

        $now = now();
        $markedDates = [];
        $affectedYears = [];
        $affectedMonths = [];

        $cursor = $rangeStart->copy();
        while ($cursor->lte($rangeEnd)) {
            $dStr = $cursor->toDateString();
            if (
                !$cursor->isSunday()
                && !isset($holidays[$dStr])
                && !isset($existingDates[$dStr])
                && empty($leaveDateMap[$dStr])
            ) {
                DB::table('attendance_days')->insert([
                    'employee_id' => $employeeId,
                    'attendance_date' => $dStr,
                    'status' => 'Leave',
                    'gross_minutes' => 0,
                    'break_minutes' => 0,
                    'net_minutes' => 0,
                    'is_late' => false,
                    'is_early_departure' => false,
                    'missing_checkout' => false,
                    'crosses_midnight' => false,
                    'entry_type' => 'Auto',
                    'source' => 'Auto Leave',
                    'remarks' => "Auto-marked leave (missed attendance before check-in on {$newDate->format('d-m-Y')})",
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $markedDates[] = $dStr;
                $affectedYears[$cursor->year] = true;
                $affectedMonths[$cursor->format('Y-m')] = $dStr;
            }
            $cursor->addDay();
        }

        // Evaluate Sandwich Rule across the full gap so Sat+Mon auto/manual leave deducts Sunday
        $this->applySandwichRuleForRange(
            $employeeId,
            $rangeStart->copy()->subDays(2)->toDateString(),
            $newDate->copy()->addDays(2)->toDateString()
        );

        foreach (array_keys($affectedYears) as $yr) {
            \App\Http\Controllers\LeaveController::ensureEmployeeBalancesForYear($employeeId, (int) $yr);
        }
        foreach ($affectedMonths as $sampleDate) {
            $this->syncUnlockedPayrollForMonth($employeeId, $sampleDate);
        }

        return $markedDates;
    }

    /**
     * Recalculate payable days & salary in any UNLOCKED payroll run for that employee's month.
     */
    public function syncUnlockedPayrollForMonth(int $employeeId, string $date): void
    {
        $dt = Carbon::parse($date);
        $runs = DB::table('payroll_runs')
            ->where('month', $dt->month)
            ->where('year', $dt->year)
            ->where('status', '!=', 'Locked')
            ->get();

        if ($runs->isEmpty()) return;

        $days = DB::table('attendance_days')
            ->where('employee_id', $employeeId)
            ->whereYear('attendance_date', $dt->year)
            ->whereMonth('attendance_date', $dt->month)
            ->get();

        $payableDays = 0.0;
        foreach ($days as $d) {
            if (in_array($d->status, ['Present', 'Late', 'Holiday', 'Weekly Off', 'Leave', 'On Leave'], true)) {
                $payableDays += 1.0;
            } elseif ($d->status === 'Half Day') {
                // 0.5 worked + 0.5 drawn from Paid Leave (PL); any excess beyond PL quota is subtracted below as LOP
                $payableDays += 1.0;
            }
        }

        // Deduct any leaves used beyond the employee's Paid Leave quota (LOP / excess leave)
        $excessLop = \App\Http\Controllers\LeaveController::calculateMonthExcessLeaveDays($employeeId, $dt->year, $dt->month);
        if ($excessLop > 0) {
            $payableDays = max(0.0, round($payableDays - $excessLop, 2));
        }

        foreach ($runs as $run) {
            $item = DB::table('payroll_items')
                ->where('payroll_run_id', $run->id)
                ->where('employee_id', $employeeId)
                ->where('is_locked', false)
                ->first();

            if (!$item) continue;

            $divisor = max(1, (int) $run->divisor_days);
            $clampedPayable = min($divisor, $payableDays);
            $perDay = round((float) $item->monthly_salary / $divisor, 2);
            $grossPayable = round($perDay * $clampedPayable, 2);
            $netSalary = max(0, round($grossPayable + (float) $item->additional_earnings - (float) $item->total_deductions, 2));

            DB::table('payroll_items')->where('id', $item->id)->update([
                'per_day_salary' => $perDay,
                'payable_days' => $clampedPayable,
                'gross_payable' => $grossPayable,
                'net_salary' => $netSalary,
                'updated_at' => now(),
            ]);

            $totals = DB::table('payroll_items')->where('payroll_run_id', $run->id)
                ->selectRaw('COALESCE(SUM(gross_payable),0) as g, COALESCE(SUM(total_deductions),0) as d, COALESCE(SUM(net_salary),0) as n')
                ->first();

            DB::table('payroll_runs')->where('id', $run->id)->update([
                'total_gross' => $totals->g,
                'total_deductions' => $totals->d,
                'total_net' => $totals->n,
                'updated_at' => now(),
            ]);
        }
    }

    private function notifyEmployee(int $employeeId, string $title, string $message, string $linkUrl): void
    {
        $userId = DB::table('employees')->where('id', $employeeId)->value('user_id');
        if (!$userId) return;

        DB::table('app_notifications')->insert([
            'user_id' => $userId,
            'category' => 'Attendance',
            'title' => $title,
            'message' => $message,
            'link_url' => $linkUrl,
            'is_read' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
