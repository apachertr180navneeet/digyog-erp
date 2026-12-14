<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    // FINAL PAYROLL METHOD: Attendance-Based Salary
    // FINAL WORKFLOW: HR Draft -> Manager Review -> HR Final -> Locked -> Payslips
    public function index()
    {
        $runs = DB::table('payroll_runs')->orderByDesc('id')->get();
        $activeRun = $runs->first();
        $items = $activeRun
            ? DB::table('payroll_items')
                ->join('employees', 'payroll_items.employee_id', '=', 'employees.id')
                ->where('payroll_items.payroll_run_id', $activeRun->id)
                ->select('payroll_items.*', 'employees.employee_code', 'employees.first_name', 'employees.last_name')
                ->get()
            : collect();
        $components = DB::table('salary_components')->orderBy('type')->get();

        return view('payroll.index', compact('runs', 'activeRun', 'items', 'components'));
    }

    public function managerApprove(int $id)
    {
        $run = DB::table('payroll_runs')->where('id', $id)->firstOrFail();
        if ($run->status === 'Locked') return back()->with('error', 'Locked payroll cannot be modified.');

        DB::table('payroll_runs')->where('id', $id)->update([
            'status' => 'HR Final Pending',
            'manager_approved_by' => Auth::id(),
            'manager_approved_at' => now(),
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Manager approved payroll draft! Sent to HR for Final Verification & Lock.');
    }

    public function hrApproveAndLock(int $id)
    {
        DB::transaction(function () use ($id) {
            $run = DB::table('payroll_runs')->where('id', $id)->lockForUpdate()->first();
            if (!$run || $run->status === 'Locked') return;

            DB::table('payroll_runs')->where('id', $id)->update([
                'status' => 'Locked',
                'hr_approved_by' => Auth::id(),
                'hr_approved_at' => now(),
                'locked_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('payroll_items')->where('payroll_run_id', $id)->update([
                'is_locked' => true, 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Payroll finalized, LOCKED, and payslips generated! Locked runs cannot be silently modified.');
    }

    public function reject(Request $request, int $id)
    {
        $run = DB::table('payroll_runs')->where('id', $id)->firstOrFail();
        if ($run->status === 'Locked') return back()->with('error', 'Locked payroll cannot be rejected or modified.');

        DB::table('payroll_runs')->where('id', $id)->update([
            'status' => 'Rejected',
            'rejection_reason' => $request->input('reason', 'Returned for attendance reconciliation correction.'),
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Payroll returned for correction.');
    }

    public function payslip(int $itemId)
    {
        $item = DB::table('payroll_items')
            ->join('payroll_runs', 'payroll_items.payroll_run_id', '=', 'payroll_runs.id')
            ->join('employees', 'payroll_items.employee_id', '=', 'employees.id')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->where('payroll_items.id', $itemId)
            ->select('payroll_items.*', 'payroll_runs.period_label', 'payroll_runs.status as run_status',
                'employees.employee_code', 'employees.first_name', 'employees.last_name', 'departments.name as dept_name')
            ->firstOrFail();
        return view('payroll.payslip', compact('item'));
    }
}
