<?php

namespace App\Http\Controllers;

use App\Services\AttendanceService;
use App\Support\CodeGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeaveController extends Controller
{
    // FINAL WORKFLOW: Employee -> Manager -> HR -> Final Approval
    // Balance updates ONLY after final HR approval!
    public function index()
    {
        $user = Auth::user();
        $employee = $user->employee();
        $canApprove = $user->hasRole('admin')
            || $user->hasPermission('leaves.approve_manager')
            || $user->hasPermission('leaves.approve_hr');

        $year = Carbon::now('Asia/Kolkata')->year;
        $activeEmployees = DB::table('employees')
            ->where('status', 'Active')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name']);

        // Automatically ensure & carry forward unused Paid Leave for the current year
        foreach ($activeEmployees as $emp) {
            self::ensureEmployeeBalancesForYear((int) $emp->id, $year);
        }

        $reqQuery = DB::table('leave_requests')
            ->join('employees', 'leave_requests.employee_id', '=', 'employees.id')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->select(
                'leave_requests.*',
                'employees.employee_code',
                'employees.first_name',
                'employees.last_name',
                'leave_types.name as leave_type_name',
                'leave_types.code as type_code'
            );

        if (!$canApprove) {
            $employee
                ? $reqQuery->where('leave_requests.employee_id', $employee->id)
                : $reqQuery->whereRaw('1 = 0');
        }
        $dbRequests = $reqQuery->orderByDesc('leave_requests.id')->get();

        // Also include manual leaves entered directly in Attendance (Leave / On Leave / manual Half Day)
        $approvedDatesByEmp = self::getApprovedLeaveDateMap($canApprove ? null : ($employee?->id ?? 0));

        $manualQuery = DB::table('attendance_days')
            ->join('employees', 'attendance_days.employee_id', '=', 'employees.id')
            ->whereIn('attendance_days.status', ['Leave', 'On Leave', 'Half Day'])
            ->where(function ($w) {
                $w->whereNull('attendance_days.source')
                  ->orWhere('attendance_days.source', '!=', 'Leave Approval');
            })
            ->select(
                'attendance_days.*',
                'employees.employee_code',
                'employees.first_name',
                'employees.last_name'
            )
            ->orderByDesc('attendance_days.attendance_date')
            ->orderByDesc('attendance_days.id');

        if (!$canApprove) {
            $employee
                ? $manualQuery->where('attendance_days.employee_id', $employee->id)
                : $manualQuery->whereRaw('1 = 0');
        }

        $manualRows = $manualQuery->get()
            ->filter(function ($m) use ($approvedDatesByEmp) {
                $dStr = Carbon::parse($m->attendance_date)->toDateString();
                return empty($approvedDatesByEmp[$m->employee_id][$dStr]);
            })
            ->map(function ($m) {
                $isHalf = $m->status === 'Half Day';
                $isAutoLeave = ($m->source ?? null) === 'Auto Leave' || ($isHalf && ($m->entry_type ?? 'Auto') === 'Auto');
                return (object) [
                    'id' => null,
                    'attendance_day_id' => $m->id,
                    'is_manual' => true,
                    'request_code' => ($isAutoLeave ? 'AUTO-' : 'MAN-') . $m->id,
                    'employee_id' => $m->employee_id,
                    'employee_code' => $m->employee_code,
                    'first_name' => $m->first_name,
                    'last_name' => $m->last_name,
                    'leave_type_name' => $isHalf ? 'Half Day Leave' : ($isAutoLeave ? 'Auto Leave' : 'Manual Leave'),
                    'type_code' => $isAutoLeave ? 'AUTO' : ($m->entry_type === 'CORRECTED' ? 'CORRECTED' : 'MANUAL'),
                    'reason' => $m->remarks ?: ($isHalf ? 'Half day attendance (0.5 PL deducted)' : ($isAutoLeave ? 'Auto-marked leave (missed attendance)' : 'Manually marked in Attendance')),
                    'from_date' => Carbon::parse($m->attendance_date)->toDateString(),
                    'to_date' => Carbon::parse($m->attendance_date)->toDateString(),
                    'day_part' => $isHalf ? 'Half Day' : 'Full Day',
                    'total_days' => $isHalf ? 0.5 : 1.0,
                    'stage' => 'Final Approved',
                    'balance_deducted' => true,
                    'entry_type' => $m->entry_type ?? 'MANUAL ENTRY',
                ];
            })
            ->values();

        $requests = $dbRequests
            ->map(function ($r) {
                $r->is_manual = false;
                $r->attendance_day_id = null;
                return $r;
            })
            ->concat($manualRows)
            ->sortByDesc('from_date')
            ->values();

        $leaveTypes = DB::table('leave_types')->orderBy('id')->get();
        $balances = $employee
            ? self::attachQuotaMetrics(
                DB::table('leave_balances')
                    ->join('leave_types', 'leave_balances.leave_type_id', '=', 'leave_types.id')
                    ->where('employee_id', $employee->id)
                    ->where('year', $year)
                    ->select('leave_balances.*', 'leave_types.name as type_name', 'leave_types.code', 'leave_types.carry_forward', 'leave_types.annual_quota')
                    ->get(),
                $year
            )
            : collect();

        $allBalances = $canApprove
            ? self::attachQuotaMetrics(
                DB::table('leave_balances')
                    ->join('employees', 'leave_balances.employee_id', '=', 'employees.id')
                    ->join('leave_types', 'leave_balances.leave_type_id', '=', 'leave_types.id')
                    ->where('employees.status', 'Active')
                    ->where('leave_balances.year', $year)
                    ->select(
                        'leave_balances.*',
                        'employees.employee_code',
                        'employees.first_name',
                        'employees.last_name',
                        'leave_types.name as type_name',
                        'leave_types.code as type_code',
                        'leave_types.carry_forward',
                        'leave_types.annual_quota'
                    )
                    ->orderBy('employees.first_name')
                    ->orderBy('leave_types.id')
                    ->get(),
                $year
            )
            : collect();

        return view('leaves.index', compact(
            'requests',
            'leaveTypes',
            'balances',
            'allBalances',
            'activeEmployees',
            'canApprove',
            'year'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $ownEmployee = $user->employee();
        $canApplyForOthers = $user->hasRole('admin') || $user->hasPermission('leaves.approve_hr');

        $data = $request->validate([
            'employee_id' => 'nullable|integer|exists:employees,id',
            'leave_type_id' => 'required|exists:leave_types,id',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'day_part' => 'required|in:Full Day,First Half,Second Half',
            'reason' => 'required|string|max:500',
        ]);

        $targetEmployeeId = ($canApplyForOthers && !empty($data['employee_id']))
            ? (int) $data['employee_id']
            : ($ownEmployee?->id ?? 0);

        if (!$targetEmployeeId) {
            return back()->with('error', 'No employee profile found.');
        }

        $from = Carbon::parse($data['from_date'])->toDateString();
        $to = $data['day_part'] === 'Full Day'
            ? Carbon::parse($data['to_date'])->toDateString()
            : $from;

        $days = $data['day_part'] === 'Full Day'
            ? (Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1)
            : 0.5;

        // Prevent duplicate overlapping leave requests for the same employee
        $hasOverlap = DB::table('leave_requests')
            ->where('employee_id', $targetEmployeeId)
            ->whereIn('stage', ['Manager Pending', 'HR Pending', 'Final Approved'])
            ->where('from_date', '<=', $to)
            ->where('to_date', '>=', $from)
            ->exists();

        if ($hasOverlap) {
            return back()
                ->withInput()
                ->with('error', 'A pending or approved leave request already overlaps these dates.');
        }

        $code = CodeGenerator::next('leave_requests', 'request_code', 'LV-', 3, 401);
        DB::table('leave_requests')->insert([
            'request_code' => $code,
            'employee_id' => $targetEmployeeId,
            'leave_type_id' => $data['leave_type_id'],
            'from_date' => $from,
            'to_date' => $to,
            'day_part' => $data['day_part'],
            'total_days' => $days,
            'reason' => $data['reason'],
            'stage' => 'Manager Pending',
            'balance_deducted' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Leave {$code} ({$days} day(s)) submitted! Routed to Manager. Balance & calendar update after final approval.");
    }

    public function managerApprove(int $id)
    {
        if (Auth::user()?->hasRole('admin')) {
            $this->finalizeLeaveApproval($id);
            return back()->with('success', 'Leave Final Approved by Admin! Leave balance updated.');
        }

        DB::table('leave_requests')->where('id', $id)->where('stage', 'Manager Pending')->update([
            'stage' => 'HR Pending',
            'manager_reviewed_by' => Auth::id(),
            'manager_reviewed_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Manager approved! Routed to HR for Final Approval (balance not deducted yet).');
    }

    public function hrFinalApprove(int $id)
    {
        $this->finalizeLeaveApproval($id);
        return back()->with('success', 'HR Final Approval complete! Leave balance updated.');
    }

    private function finalizeLeaveApproval(int $id): void
    {
        $affectedMonths = [];
        $employeeId = 0;

        DB::transaction(function () use ($id, &$affectedMonths, &$employeeId) {
            $req = DB::table('leave_requests')
                ->where('id', $id)
                ->whereIn('stage', ['Manager Pending', 'HR Pending'])
                ->lockForUpdate()
                ->first();
            if (!$req) return;

            $employeeId = (int) $req->employee_id;
            $now = now();
            $leaveType = DB::table('leave_types')->where('id', $req->leave_type_id)->first();
            $leaveLabel = $leaveType
                ? "{$leaveType->name} ({$leaveType->code}) - {$req->request_code}"
                : "Approved Leave ({$req->request_code})";
            $targetStatus = $req->day_part === 'Full Day' ? 'Leave' : 'Half Day';

            DB::table('leave_requests')->where('id', $id)->update([
                'stage' => 'Final Approved',
                'manager_reviewed_by' => $req->manager_reviewed_by ?? Auth::id(),
                'manager_reviewed_at' => $req->manager_reviewed_at ?? $now,
                'hr_reviewed_by' => Auth::id(),
                'hr_reviewed_at' => $now,
                'balance_deducted' => true,
                'updated_at' => $now,
            ]);

            // Sync leave balances accurately for every year spanned by this leave
            $from = Carbon::parse($req->from_date)->startOfDay();
            $to = Carbon::parse($req->to_date)->startOfDay();
            for ($yr = $from->year; $yr <= $to->year; $yr++) {
                self::ensureEmployeeBalancesForYear($employeeId, $yr);
            }

            // Upsert Leave / Half Day onto attendance_days so Attendance, Calendar, and Payroll all reflect it
            $cursor = $from->copy();
            while ($cursor->lte($to)) {
                $dStr = $cursor->toDateString();
                $affectedMonths[$cursor->format('Y-m')] = $dStr;

                $existingDay = DB::table('attendance_days')
                    ->where('employee_id', $employeeId)
                    ->where('attendance_date', $dStr)
                    ->first();

                if (!$existingDay) {
                    DB::table('attendance_days')->insert([
                        'employee_id' => $employeeId,
                        'attendance_date' => $dStr,
                        'status' => $targetStatus,
                        'gross_minutes' => 0,
                        'break_minutes' => 0,
                        'net_minutes' => 0,
                        'is_late' => false,
                        'is_early_departure' => false,
                        'missing_checkout' => false,
                        'crosses_midnight' => false,
                        'entry_type' => 'Auto',
                        'source' => 'Leave Approval',
                        'remarks' => $leaveLabel,
                        'updated_by' => Auth::id(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } elseif (
                    in_array($existingDay->status, ['Absent', 'Leave', 'On Leave'], true)
                    || ((int) $existingDay->net_minutes === 0 && !in_array($existingDay->status, ['Present', 'Late', 'Holiday', 'Weekly Off'], true))
                ) {
                    DB::table('attendance_days')->where('id', $existingDay->id)->update([
                        'status' => $targetStatus,
                        'source' => 'Leave Approval',
                        'remarks' => $leaveLabel,
                        'updated_by' => Auth::id(),
                        'updated_at' => $now,
                    ]);
                }

                $cursor->addDay();
            }
        });

        if ($employeeId > 0 && !empty($affectedMonths)) {
            $attService = app(AttendanceService::class);
            $dates = array_values($affectedMonths);
            sort($dates);
            $attService->applySandwichRuleForRange(
                $employeeId,
                Carbon::parse(reset($dates))->subDays(2)->toDateString(),
                Carbon::parse(end($dates))->addDays(2)->toDateString()
            );
            foreach ($affectedMonths as $sampleDate) {
                $attService->syncUnlockedPayrollForMonth($employeeId, $sampleDate);
            }
        }
    }

    public function reject(int $id)
    {
        $affectedMonths = [];
        $employeeId = 0;

        DB::transaction(function () use ($id, &$affectedMonths, &$employeeId) {
            $req = DB::table('leave_requests')->where('id', $id)->lockForUpdate()->first();
            if (!$req) return;

            $wasApproved = $req->stage === 'Final Approved';
            $employeeId = (int) $req->employee_id;
            $now = now();

            DB::table('leave_requests')->where('id', $id)->update([
                'stage' => 'Rejected',
                'balance_deducted' => false,
                'hr_reviewed_by' => Auth::id(),
                'hr_reviewed_at' => $now,
                'updated_at' => $now,
            ]);

            if ($wasApproved) {
                $from = Carbon::parse($req->from_date)->startOfDay();
                $to = Carbon::parse($req->to_date)->startOfDay();

                for ($yr = $from->year; $yr <= $to->year; $yr++) {
                    self::ensureEmployeeBalancesForYear($employeeId, $yr);
                }

                $cursor = $from->copy();
                while ($cursor->lte($to)) {
                    $dStr = $cursor->toDateString();
                    $affectedMonths[$cursor->format('Y-m')] = $dStr;

                    $day = DB::table('attendance_days')
                        ->where('employee_id', $employeeId)
                        ->where('attendance_date', $dStr)
                        ->first();
                    if ($day && $day->source === 'Leave Approval' && (int) $day->net_minutes === 0) {
                        $hasSessions = DB::table('attendance_sessions')->where('attendance_day_id', $day->id)->exists();
                        if (!$hasSessions) {
                            DB::table('attendance_days')->where('id', $day->id)->delete();
                        }
                    }

                    $cursor->addDay();
                }
            }
        });

        if ($employeeId > 0 && !empty($affectedMonths)) {
            $attService = app(AttendanceService::class);
            $dates = array_values($affectedMonths);
            sort($dates);
            $attService->applySandwichRuleForRange(
                $employeeId,
                Carbon::parse(reset($dates))->subDays(2)->toDateString(),
                Carbon::parse(end($dates))->addDays(2)->toDateString()
            );
            foreach ($affectedMonths as $sampleDate) {
                $attService->syncUnlockedPayrollForMonth($employeeId, $sampleDate);
            }
        }

        return back()->with('success', 'Leave request rejected and balances synced.');
    }

    /**
     * Carry forward unused Paid Leave (carry_forward = true) from current year to next year.
     */
    public function carryForwardNextYear(Request $request)
    {
        $fromYear = (int) $request->input('from_year', Carbon::now('Asia/Kolkata')->year);
        $toYear = $fromYear + 1;

        $employees = DB::table('employees')->where('status', 'Active')->pluck('id');
        $processed = 0;

        foreach ($employees as $empId) {
            $processed += self::ensureEmployeeBalancesForYear((int) $empId, $toYear);
        }

        $msg = "Paid Leave carry forward completed from {$fromYear} to {$toYear} ({$processed} balance record(s) updated).";
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    /**
     * Ensure an employee has leave_balances for $year, accruing 1 Paid Leave per month from joining_date
     * and carrying forward unused balance from $year - 1 where carry_forward is enabled.
     */
    public static function ensureEmployeeBalancesForYear(int $employeeId, int $year): int
    {
        $employee = DB::table('employees')->where('id', $employeeId)->first(['id', 'joining_date', 'created_at']);
        if (!$employee) {
            return 0;
        }

        $nowIst = Carbon::now('Asia/Kolkata');
        $joinDate = $employee->joining_date
            ? Carbon::parse($employee->joining_date, 'Asia/Kolkata')
            : ($employee->created_at ? Carbon::parse($employee->created_at, 'Asia/Kolkata') : Carbon::create($year, 1, 1, 0, 0, 0, 'Asia/Kolkata'));

        $leaveTypes = DB::table('leave_types')->get();
        $now = now();
        $updated = 0;

        foreach ($leaveTypes as $lt) {
            $isMonthlyAccrual = strtoupper((string) $lt->code) === 'PL' || (bool) $lt->is_paid;

            if ((float) $lt->annual_quota <= 0 && !$lt->carry_forward && !$isMonthlyAccrual) {
                continue;
            }

            // Calculate accrued quota for $year based on joining_date
            if ($isMonthlyAccrual) {
                $monthlyRate = (float) $lt->annual_quota > 0 ? round((float) $lt->annual_quota / 12, 2) : 1.0;
                if ($joinDate->year > $year || $year > $nowIst->year) {
                    $monthsInYear = 0;
                } else {
                    $startMonth = ($joinDate->year === $year) ? $joinDate->month : 1;
                    $endMonth = ($year === $nowIst->year) ? $nowIst->month : 12;
                    $monthsInYear = $endMonth >= $startMonth ? ($endMonth - $startMonth + 1) : 0;
                }
                $baseAllocated = round($monthsInYear * $monthlyRate, 1);
            } else {
                $baseAllocated = (float) $lt->annual_quota;
            }

            // Carry forward unused balance from previous year (if enabled and joined before $year)
            $carry = 0.0;
            if ($lt->carry_forward && $joinDate->year < $year) {
                $prev = DB::table('leave_balances')
                    ->where('employee_id', $employeeId)
                    ->where('leave_type_id', $lt->id)
                    ->where('year', $year - 1)
                    ->first();

                if (!$prev && ($year - 1) >= max($joinDate->year, $nowIst->year - 5)) {
                    self::ensureEmployeeBalancesForYear($employeeId, $year - 1);
                    $prev = DB::table('leave_balances')
                        ->where('employee_id', $employeeId)
                        ->where('leave_type_id', $lt->id)
                        ->where('year', $year - 1)
                        ->first();
                }

                if ($prev && (float) $prev->available > 0) {
                    $carry = (float) $prev->available;
                }
            }

            // Actual total leave days taken in $year (approved + manual/auto/half-day for PL)
            $rawUsed = self::calculateUsedDaysInYear($employeeId, (int) $lt->id, $year);
            if (strtoupper((string) $lt->code) === 'PL') {
                $rawUsed = round($rawUsed + self::calculateManualLeaveDaysInYear($employeeId, $year), 1);
            }

            $totalAllocated = round($baseAllocated + $carry, 1);
            // Cap Paid Leave "used" at the available quota; excess is tracked separately as LOP
            $cappedUsed = round(min($totalAllocated, $rawUsed), 1);
            $available = round(max(0, $totalAllocated - $rawUsed), 1);

            $existing = DB::table('leave_balances')
                ->where('employee_id', $employeeId)
                ->where('leave_type_id', $lt->id)
                ->where('year', $year)
                ->first();

            if (!$existing) {
                DB::table('leave_balances')->insert([
                    'employee_id' => $employeeId,
                    'leave_type_id' => $lt->id,
                    'year' => $year,
                    'allocated' => $totalAllocated,
                    'carried_forward' => $carry,
                    'used' => $cappedUsed,
                    'available' => $available,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $updated++;
            } elseif (
                round((float) $existing->allocated, 1) !== $totalAllocated
                || round((float) ($existing->carried_forward ?? 0), 1) !== round($carry, 1)
                || round((float) $existing->used, 1) !== $cappedUsed
                || round((float) $existing->available, 1) !== $available
            ) {
                DB::table('leave_balances')->where('id', $existing->id)->update([
                    'allocated' => $totalAllocated,
                    'carried_forward' => $carry,
                    'used' => $cappedUsed,
                    'available' => $available,
                    'updated_at' => $now,
                ]);
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * Accurately calculate approved leave days falling within a specific calendar year
     * (handles multi-year date ranges and 0.5 half-day requests).
     */
    private static function calculateUsedDaysInYear(int $employeeId, int $leaveTypeId, int $year): float
    {
        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $yearEnd = Carbon::create($year, 12, 31)->startOfDay();

        $approved = DB::table('leave_requests')
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('stage', 'Final Approved')
            ->where('from_date', '<=', $yearEnd->toDateString())
            ->where('to_date', '>=', $yearStart->toDateString())
            ->get(['from_date', 'to_date', 'day_part', 'total_days']);

        $used = 0.0;
        foreach ($approved as $lv) {
            if ($lv->day_part !== 'Full Day') {
                $used += (float) ($lv->total_days ?: 0.5);
            } else {
                $start = Carbon::parse($lv->from_date)->startOfDay()->max($yearStart);
                $end = Carbon::parse($lv->to_date)->startOfDay()->min($yearEnd);
                if ($start->lte($end)) {
                    $used += (float) ($start->diffInDays($end) + 1);
                }
            }
        }

        return round($used, 1);
    }

    /**
     * Build map [employee_id][Y-m-d] => true for all Final Approved leave_requests dates.
     */
    public static function getApprovedLeaveDateMap(?int $employeeId = null, ?int $year = null): array
    {
        $q = DB::table('leave_requests')
            ->where('stage', 'Final Approved')
            ->select('employee_id', 'from_date', 'to_date');

        if ($employeeId !== null) {
            if ($employeeId <= 0) return [];
            $q->where('employee_id', $employeeId);
        }
        if ($year !== null) {
            $q->where('from_date', '<=', "{$year}-12-31")
              ->where('to_date', '>=', "{$year}-01-01");
        }

        $map = [];
        foreach ($q->get() as $lv) {
            $cursor = Carbon::parse($lv->from_date)->startOfDay();
            $end = Carbon::parse($lv->to_date)->startOfDay();
            if ($year !== null) {
                $cursor = $cursor->max(Carbon::create($year, 1, 1)->startOfDay());
                $end = $end->min(Carbon::create($year, 12, 31)->startOfDay());
            }
            while ($cursor->lte($end)) {
                $map[$lv->employee_id][$cursor->toDateString()] = true;
                $cursor->addDay();
            }
        }

        return $map;
    }

    /**
     * Attach pending_days (Manager/HR Pending in $year), exceeded_days (LOP beyond quota),
     * and net_pending_available (available after pending requests) to leave balance rows.
     */
    public static function attachQuotaMetrics($balances, int $year)
    {
        if (!$balances || $balances->isEmpty()) {
            return $balances;
        }

        $empIds = $balances->pluck('employee_id')->unique()->values()->all();
        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $yearEnd = Carbon::create($year, 12, 31)->startOfDay();

        $pendingRows = DB::table('leave_requests')
            ->whereIn('employee_id', $empIds)
            ->whereIn('stage', ['Manager Pending', 'HR Pending'])
            ->where('from_date', '<=', $yearEnd->toDateString())
            ->where('to_date', '>=', $yearStart->toDateString())
            ->get(['employee_id', 'leave_type_id', 'from_date', 'to_date', 'day_part', 'total_days']);

        $pendingMap = [];
        foreach ($pendingRows as $pr) {
            if ($pr->day_part !== 'Full Day') {
                $days = (float) ($pr->total_days ?: 0.5);
            } else {
                $s = Carbon::parse($pr->from_date)->startOfDay()->max($yearStart);
                $e = Carbon::parse($pr->to_date)->startOfDay()->min($yearEnd);
                $days = $s->lte($e) ? (float) ($s->diffInDays($e) + 1) : 0.0;
            }
            $key = $pr->employee_id . ':' . $pr->leave_type_id;
            $pendingMap[$key] = round(($pendingMap[$key] ?? 0.0) + $days, 1);
        }

        return $balances->map(function ($b) use ($pendingMap, $year) {
            $key = $b->employee_id . ':' . $b->leave_type_id;
            $allocated = (float) ($b->allocated ?? 0);
            $ltCode = strtoupper((string) ($b->code ?? $b->type_code ?? ''));
            $rawUsed = self::calculateUsedDaysInYear((int) $b->employee_id, (int) $b->leave_type_id, $year);
            if ($ltCode === 'PL') {
                $rawUsed = round($rawUsed + self::calculateManualLeaveDaysInYear((int) $b->employee_id, $year), 1);
            }
            $pending = (float) ($pendingMap[$key] ?? 0);
            $cappedUsed = round(min($allocated, $rawUsed), 1);
            $available = round(max(0, $allocated - $rawUsed), 1);
            $exceeded = round(max(0, $rawUsed - $allocated), 1);

            $b->raw_used = $rawUsed;
            $b->used = $cappedUsed;
            $b->available = $available;
            $b->pending_days = round($pending, 1);
            $b->exceeded_days = $exceeded;
            $b->net_available = round(max(0, $available - $pending), 1);
            return $b;
        });
    }

    /**
     * Calculate excess Paid Leave (LOP) days incurred strictly within ($year, $month)
     * when total PL used (approved + manual/auto leaves) exceeds that year's allocated quota.
     */
    public static function calculateMonthExcessLeaveDays(int $employeeId, int $year, int $month): float
    {
        $pl = DB::table('leave_types')->where('code', 'PL')->first(['id']);
        if (!$pl) {
            return 0.0;
        }

        self::ensureEmployeeBalancesForYear($employeeId, $year);
        $bal = DB::table('leave_balances')
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $pl->id)
            ->where('year', $year)
            ->first(['allocated']);

        $allocated = (float) ($bal->allocated ?? 0);
        $yearStart = Carbon::create($year, 1, 1)->startOfDay();
        $monthEnd = Carbon::create($year, $month, 1)->endOfMonth()->startOfDay();
        $prevMonthEnd = $month > 1 ? Carbon::create($year, $month - 1, 1)->endOfMonth()->startOfDay() : null;

        $usedUpToMonth = self::calculateCombinedPlUsedUpTo($employeeId, (int) $pl->id, $yearStart, $monthEnd);
        $usedBeforeMonth = $prevMonthEnd
            ? self::calculateCombinedPlUsedUpTo($employeeId, (int) $pl->id, $yearStart, $prevMonthEnd)
            : 0.0;

        $excessUpToMonth = max(0.0, $usedUpToMonth - $allocated);
        $excessBeforeMonth = max(0.0, $usedBeforeMonth - $allocated);

        return round(max(0.0, $excessUpToMonth - $excessBeforeMonth), 1);
    }

    private static function calculateCombinedPlUsedUpTo(int $employeeId, int $plTypeId, Carbon $rangeStart, Carbon $rangeEnd): float
    {
        $approved = DB::table('leave_requests')
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $plTypeId)
            ->where('stage', 'Final Approved')
            ->where('from_date', '<=', $rangeEnd->toDateString())
            ->where('to_date', '>=', $rangeStart->toDateString())
            ->get(['from_date', 'to_date', 'day_part', 'total_days']);

        $approvedDates = [];
        $total = 0.0;
        foreach ($approved as $lv) {
            if ($lv->day_part !== 'Full Day') {
                $dStr = Carbon::parse($lv->from_date)->toDateString();
                $approvedDates[$dStr] = true;
                $total += (float) ($lv->total_days ?: 0.5);
            } else {
                $c = Carbon::parse($lv->from_date)->startOfDay()->max($rangeStart);
                $e = Carbon::parse($lv->to_date)->startOfDay()->min($rangeEnd);
                while ($c->lte($e)) {
                    $approvedDates[$c->toDateString()] = true;
                    $total += 1.0;
                    $c->addDay();
                }
            }
        }

        $manualRows = DB::table('attendance_days')
            ->where('employee_id', $employeeId)
            ->whereBetween('attendance_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->whereIn('status', ['Leave', 'On Leave', 'Half Day'])
            ->where(function ($w) {
                $w->whereNull('source')
                  ->orWhere('source', '!=', 'Leave Approval');
            })
            ->get(['attendance_date', 'status']);

        foreach ($manualRows as $row) {
            $dStr = Carbon::parse($row->attendance_date)->toDateString();
            if (!empty($approvedDates[$dStr])) {
                continue;
            }
            $total += $row->status === 'Half Day' ? 0.5 : 1.0;
        }

        return round($total, 1);
    }

    /**
     * Count manual Leave / On Leave (1.0) and manually entered Half Day (0.5) rows in attendance_days
     * for $employeeId in $year that aren't already represented by a Final Approved leave_request.
     */
    private static function calculateManualLeaveDaysInYear(int $employeeId, int $year): float
    {
        $approvedMap = self::getApprovedLeaveDateMap($employeeId, $year);

        $rows = DB::table('attendance_days')
            ->where('employee_id', $employeeId)
            ->whereYear('attendance_date', $year)
            ->whereIn('status', ['Leave', 'On Leave', 'Half Day'])
            ->where(function ($w) {
                $w->whereNull('source')
                  ->orWhere('source', '!=', 'Leave Approval');
            })
            ->get(['attendance_date', 'status']);

        $total = 0.0;
        foreach ($rows as $row) {
            $dStr = Carbon::parse($row->attendance_date)->toDateString();
            if (!empty($approvedMap[$employeeId][$dStr])) {
                continue;
            }
            $total += $row->status === 'Half Day' ? 0.5 : 1.0;
        }

        return round($total, 1);
    }
}
