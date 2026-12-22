<?php

namespace App\Http\Controllers;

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
        $requests = DB::table('leave_requests')
            ->join('employees', 'leave_requests.employee_id', '=', 'employees.id')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->select('leave_requests.*', 'employees.employee_code', 'employees.first_name', 'employees.last_name', 'leave_types.name as leave_type_name', 'leave_types.code as type_code')
            ->orderByDesc('leave_requests.id')->get();
        $leaveTypes = DB::table('leave_types')->get();
        $employee = Auth::user()->employee();
        $year = Carbon::now('Asia/Kolkata')->year;
        // Automatically ensure & carry forward unused Paid Leave for the current year
        foreach (DB::table('employees')->where('status', 'Active')->pluck('id') as $empId) {
            self::ensureEmployeeBalancesForYear((int) $empId, $year);
        }
        $balances = $employee
            ? DB::table('leave_balances')->join('leave_types', 'leave_balances.leave_type_id', '=', 'leave_types.id')
                ->where('employee_id', $employee->id)->where('year', $year)
                ->select('leave_balances.*', 'leave_types.name as type_name', 'leave_types.code', 'leave_types.carry_forward')->get()
            : collect();

        return view('leaves.index', compact('requests', 'leaveTypes', 'balances', 'year'));
    }

    public function store(Request $request)
    {
        $employee = Auth::user()->employee();
        if (!$employee) return back()->with('error', 'No employee profile found.');

        $data = $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'day_part' => 'required|string',
            'reason' => 'required|string|max:500',
        ]);

        $days = $data['day_part'] === 'Full Day'
            ? Carbon::parse($data['from_date'])->diffInDays(Carbon::parse($data['to_date'])) + 1
            : 0.5;

        $code = 'LV-' . (400 + DB::table('leave_requests')->count() + 1);
        DB::table('leave_requests')->insert([
            'request_code' => $code,
            'employee_id' => $employee->id,
            'leave_type_id' => $data['leave_type_id'],
            'from_date' => $data['from_date'],
            'to_date' => $data['to_date'],
            'day_part' => $data['day_part'],
            'total_days' => $days,
            'reason' => $data['reason'],
            'stage' => 'Manager Pending',
            'balance_deducted' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('success', "Leave {$code} submitted! Routed to Manager (Stage 2). Balance will update only after HR final approval.");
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
        DB::transaction(function () use ($id) {
            $req = DB::table('leave_requests')
                ->where('id', $id)
                ->whereIn('stage', ['Manager Pending', 'HR Pending'])
                ->lockForUpdate()
                ->first();
            if (!$req) return;

            $now = now();
            DB::table('leave_requests')->where('id', $id)->update([
                'stage' => 'Final Approved',
                'manager_reviewed_by' => $req->manager_reviewed_by ?? Auth::id(),
                'manager_reviewed_at' => $req->manager_reviewed_at ?? $now,
                'hr_reviewed_by' => Auth::id(),
                'hr_reviewed_at' => $now,
                'balance_deducted' => true,
                'updated_at' => $now,
            ]);

            if (!$req->balance_deducted) {
                $bal = DB::table('leave_balances')
                    ->where('employee_id', $req->employee_id)
                    ->where('leave_type_id', $req->leave_type_id)
                    ->where('year', Carbon::parse($req->from_date)->year)
                    ->first();
                if ($bal) {
                    DB::table('leave_balances')->where('id', $bal->id)->update([
                        'used' => $bal->used + $req->total_days,
                        'available' => max(0, $bal->available - $req->total_days),
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    public function reject(int $id)
    {
        DB::table('leave_requests')->where('id', $id)->update([
            'stage' => 'Rejected',
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Leave request rejected.');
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

            // Actual used days from Final Approved leave requests in $year
            $actualUsed = (float) DB::table('leave_requests')
                ->where('employee_id', $employeeId)
                ->where('leave_type_id', $lt->id)
                ->where('stage', 'Final Approved')
                ->whereYear('from_date', $year)
                ->sum('total_days');

            $totalAllocated = round($baseAllocated + $carry, 1);
            $available = round(max(0, $totalAllocated - $actualUsed), 1);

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
                    'used' => $actualUsed,
                    'available' => $available,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $updated++;
            } elseif (
                round((float) $existing->allocated, 1) !== $totalAllocated
                || round((float) ($existing->carried_forward ?? 0), 1) !== round($carry, 1)
                || round((float) $existing->used, 1) !== round($actualUsed, 1)
                || round((float) $existing->available, 1) !== $available
            ) {
                DB::table('leave_balances')->where('id', $existing->id)->update([
                    'allocated' => $totalAllocated,
                    'carried_forward' => $carry,
                    'used' => $actualUsed,
                    'available' => $available,
                    'updated_at' => $now,
                ]);
                $updated++;
            }
        }

        return $updated;
    }
}
