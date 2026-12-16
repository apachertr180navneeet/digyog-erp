<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceRequestForm;
use App\Http\Requests\StoreManualAttendanceRequest;
use App\Http\Requests\UpdateManualAttendanceRequest;
use App\Models\AttendanceAuditLog;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceDay;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttendanceManagementController extends Controller
{
    public function __construct(private readonly AttendanceService $service)
    {
    }

    public function createManual(Request $request)
    {
        $employees = DB::table('employees')->where('status', 'Active')->orderBy('first_name')->get();
        $statuses = AttendanceService::STATUSES;
        $scenarios = AttendanceService::SCENARIOS;
        $prefillDate = $request->query('date', Carbon::today('Asia/Kolkata')->toDateString());
        $prefillEmployee = $request->query('employee_id');

        return view('attendance.manual-create', compact('employees', 'statuses', 'scenarios', 'prefillDate', 'prefillEmployee'));
    }

    public function storeManual(StoreManualAttendanceRequest $request)
    {
        $data = $request->validated();
        $source = $data['source'] ?? 'Manual';

        $day = $this->service->createManualAttendance($data, Auth::id(), $source);

        return redirect()
            ->route('attendance.index', ['date' => $day->attendance_date])
            ->with('success', 'Manual attendance saved successfully (marked as MANUAL ENTRY).');
    }

    public function edit(int $id)
    {
        $day = AttendanceDay::with(['employee', 'sessions'])->findOrFail($id);
        $firstSession = $day->sessions->sortBy('id')->first();
        $lastSession = $day->sessions->sortByDesc('id')->first();

        $checkInHm = $firstSession?->checked_in_at
            ? Carbon::parse($firstSession->checked_in_at, 'UTC')->setTimezone('Asia/Kolkata')->format('H:i')
            : '';
        $checkOutHm = $lastSession?->checked_out_at
            ? Carbon::parse($lastSession->checked_out_at, 'UTC')->setTimezone('Asia/Kolkata')->format('H:i')
            : '';

        $statuses = AttendanceService::STATUSES;
        $scenarios = AttendanceService::SCENARIOS;
        $isLocked = $this->service->isPayrollLockedForDate($day->attendance_date);
        $logs = AttendanceAuditLog::with('updater')
            ->where('employee_id', $day->employee_id)
            ->where('attendance_date', $day->attendance_date)
            ->orderByDesc('id')
            ->get();

        return view('attendance.edit', compact('day', 'checkInHm', 'checkOutHm', 'statuses', 'scenarios', 'isLocked', 'logs'));
    }

    public function update(UpdateManualAttendanceRequest $request, int $id)
    {
        $data = $request->validated();
        $source = $data['source'] ?? 'Manual';

        $day = $this->service->updateAttendance($id, $data, Auth::id(), $source, 'Correction');

        return redirect()
            ->route('attendance.index', ['date' => $day->attendance_date])
            ->with('success', 'Attendance updated & logged in audit history (marked as CORRECTED).');
    }

    public function calendar(Request $request)
    {
        $user = Auth::user();
        $isEmployee = $user->roleSlug() === 'employee';
        $myEmp = $user->employee();

        $month = (int) $request->query('month', Carbon::now('Asia/Kolkata')->month);
        $year = (int) $request->query('year', Carbon::now('Asia/Kolkata')->year);
        $employees = $isEmployee && $myEmp
            ? collect([$myEmp])
            : DB::table('employees')->where('status', 'Active')->orderBy('first_name')->get();

        $selectedEmployeeId = $isEmployee
            ? ($myEmp?->id)
            : (int) ($request->query('employee_id') ?: ($employees->first()?->id ?? 0));

        $startOfMonth = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Kolkata');
        $daysInMonth = $startOfMonth->daysInMonth;
        $startWeekday = $startOfMonth->dayOfWeek; // 0 = Sun

        $records = $selectedEmployeeId
            ? AttendanceDay::with('sessions')
                ->where('employee_id', $selectedEmployeeId)
                ->whereYear('attendance_date', $year)
                ->whereMonth('attendance_date', $month)
                ->get()
                ->keyBy('attendance_date')
            : collect();

        return view('attendance.calendar', compact(
            'month', 'year', 'employees', 'selectedEmployeeId', 'startOfMonth', 'daysInMonth', 'startWeekday', 'records', 'isEmployee'
        ));
    }

    public function requestsIndex(Request $request)
    {
        $user = Auth::user();
        $emp = $user->employee();
        $isEmployeeOnly = $user->roleSlug() === 'employee' && !$user->hasPermission('attendance.approve');
        $statusFilter = $request->query('status', 'Pending');

        $q = AttendanceCorrection::with(['employee', 'reviewer'])
            ->orderByDesc('id');

        if ($isEmployeeOnly) {
            $emp ? $q->where('employee_id', $emp->id) : $q->whereRaw('1 = 0');
        } elseif ($statusFilter && $statusFilter !== 'all') {
            $q->where('status', $statusFilter);
        }

        $requests = $q->get();
        $pendingCount = AttendanceCorrection::where('status', 'Pending')
            ->when($isEmployeeOnly && $emp, fn ($x) => $x->where('employee_id', $emp->id))
            ->count();

        $scenarios = AttendanceService::SCENARIOS;
        $statuses = AttendanceService::STATUSES;

        return view('attendance.requests.index', compact('requests', 'statusFilter', 'pendingCount', 'emp', 'isEmployeeOnly', 'scenarios', 'statuses'));
    }

    public function storeRequest(StoreAttendanceRequestForm $request)
    {
        $employee = Auth::user()->employee();
        if (!$employee) {
            return back()->with('error', 'No employee profile linked to your account.');
        }

        $this->service->submitCorrectionRequest($employee->id, $request->validated());

        return redirect()
            ->route('attendance.requests.index', ['status' => 'all'])
            ->with('success', 'Missed attendance request submitted for Admin/HR approval.');
    }

    public function showRequest(int $id)
    {
        $req = AttendanceCorrection::with(['employee', 'reviewer'])->findOrFail($id);
        $user = Auth::user();
        $myEmp = $user->employee();

        if ($user->roleSlug() === 'employee' && !$user->hasPermission('attendance.approve') && (!$myEmp || $req->employee_id !== $myEmp->id)) {
            abort(403, 'You can only view your own attendance requests.');
        }

        $existingDay = AttendanceDay::with('sessions')
            ->where('employee_id', $req->employee_id)
            ->where('attendance_date', $req->attendance_date)
            ->first();

        $isLocked = $this->service->isPayrollLockedForDate($req->attendance_date);

        return view('attendance.requests.show', compact('req', 'existingDay', 'isLocked'));
    }

    public function approveRequest(Request $request, int $id)
    {
        $comment = $request->input('review_comment');
        $this->service->approveCorrectionRequest($id, Auth::id(), $comment);

        return redirect()
            ->route('attendance.requests.show', $id)
            ->with('success', 'Attendance request approved, attendance updated, and audit log recorded.');
    }

    public function rejectRequest(Request $request, int $id)
    {
        $data = $request->validate([
            'review_comment' => 'required|string|min:3|max:400',
        ]);

        $this->service->rejectCorrectionRequest($id, Auth::id(), $data['review_comment']);

        return redirect()
            ->route('attendance.requests.show', $id)
            ->with('success', 'Attendance request rejected and employee notified.');
    }

    public function history(Request $request)
    {
        $q = AttendanceAuditLog::with(['employee', 'updater'])->orderByDesc('id');

        if ($empId = $request->query('employee_id')) {
            $q->where('employee_id', $empId);
        }
        if ($date = $request->query('date')) {
            $q->where('attendance_date', $date);
        }
        if ($src = $request->query('source')) {
            $q->where('source', $src);
        }

        $logs = $q->limit(200)->get();
        $employees = DB::table('employees')->orderBy('first_name')->get();

        return view('attendance.history', compact('logs', 'employees'));
    }

    public function monthlyReport(Request $request)
    {
        $user = Auth::user();
        $isEmployee = $user->roleSlug() === 'employee';
        $myEmp = $user->employee();

        $month = (int) $request->query('month', Carbon::now('Asia/Kolkata')->month);
        $year = (int) $request->query('year', Carbon::now('Asia/Kolkata')->year);

        $empQuery = DB::table('employees')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->select('employees.*', 'departments.name as dept_name')
            ->orderBy('employees.first_name');

        if ($isEmployee) {
            $myEmp ? $empQuery->where('employees.id', $myEmp->id) : $empQuery->whereRaw('1 = 0');
        }
        $employees = $empQuery->get();

        $days = DB::table('attendance_days')
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get()
            ->groupBy('employee_id');

        $rows = $employees->map(function ($emp) use ($days) {
            $empDays = $days->get($emp->id, collect());
            $present = $empDays->whereIn('status', ['Present', 'Late'])->count();
            $halfDay = $empDays->where('status', 'Half Day')->count();
            $absent = $empDays->where('status', 'Absent')->count();
            $leave = $empDays->whereIn('status', ['Leave', 'On Leave'])->count();
            $holiday = $empDays->whereIn('status', ['Holiday', 'Weekly Off'])->count();
            $manualCount = $empDays->where('entry_type', 'MANUAL ENTRY')->count();
            $correctedCount = $empDays->where('entry_type', 'CORRECTED')->count();
            $netMins = (int) $empDays->sum('net_minutes');
            $payableDays = $present + $leave + $holiday + ($halfDay * 0.5);

            return (object) [
                'employee' => $emp,
                'present' => $present,
                'half_day' => $halfDay,
                'absent' => $absent,
                'leave' => $leave,
                'holiday' => $holiday,
                'manual_count' => $manualCount,
                'corrected_count' => $correctedCount,
                'net_minutes' => $netMins,
                'payable_days' => $payableDays,
            ];
        });

        $isLocked = $this->service->isPayrollLockedForDate(Carbon::create($year, $month, 1)->toDateString());

        return view('attendance.monthly-report', compact('rows', 'month', 'year', 'isLocked'));
    }
}
