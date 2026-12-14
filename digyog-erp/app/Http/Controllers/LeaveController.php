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
        $balances = $employee
            ? DB::table('leave_balances')->join('leave_types', 'leave_balances.leave_type_id', '=', 'leave_types.id')
                ->where('employee_id', $employee->id)->where('year', 2026)
                ->select('leave_balances.*', 'leave_types.name as type_name', 'leave_types.code')->get()
            : collect();

        return view('leaves.index', compact('requests', 'leaveTypes', 'balances'));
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
        DB::transaction(function () use ($id) {
            $req = DB::table('leave_requests')->where('id', $id)->where('stage', 'HR Pending')->lockForUpdate()->first();
            if (!$req) return;

            DB::table('leave_requests')->where('id', $id)->update([
                'stage' => 'Final Approved',
                'hr_reviewed_by' => Auth::id(),
                'hr_reviewed_at' => now(),
                'balance_deducted' => true,
                'updated_at' => now(),
            ]);

            // Deduct balance ONLY here (after final HR approval)
            $bal = DB::table('leave_balances')
                ->where('employee_id', $req->employee_id)
                ->where('leave_type_id', $req->leave_type_id)
                ->where('year', Carbon::parse($req->from_date)->year)
                ->first();
            if ($bal) {
                DB::table('leave_balances')->where('id', $bal->id)->update([
                    'used' => $bal->used + $req->total_days,
                    'available' => max(0, $bal->available - $req->total_days),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'HR Final Approval complete! Leave balance updated.');
    }

    public function reject(int $id)
    {
        DB::table('leave_requests')->where('id', $id)->update([
            'stage' => 'Rejected',
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Leave request rejected.');
    }
}
