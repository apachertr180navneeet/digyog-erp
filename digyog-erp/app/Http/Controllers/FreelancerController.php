<?php

namespace App\Http\Controllers;

use App\Services\TaskDetailService;
use App\Support\CodeGenerator;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class FreelancerController extends Controller
{
    private function ensureAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403, 'Only Admin can manage freelancers.');
    }

    private function extractDriveLinks(Request $request): array
    {
        return TaskDetailService::extractDriveLinks($request);
    }

    public function index(Request $request)
    {
        return $this->renderHub($request, 'freelancers');
    }

    public function projectsPage(Request $request)
    {
        return $this->renderHub($request, 'projects');
    }

    public function tasksPage(Request $request)
    {
        return $this->renderHub($request, 'tasks');
    }

    public function categoriesPage(Request $request)
    {
        return $this->renderHub($request, 'categories');
    }

    private function renderHub(Request $request, string $activeSection)
    {
        $this->ensureAdmin();

        $q = DB::table('freelancers')
            ->leftJoin('users', 'freelancers.user_id', '=', 'users.id')
            ->select(
                'freelancers.*',
                'users.email',
                'users.last_login_at',
                DB::raw('(SELECT COUNT(*) FROM freelancer_projects WHERE freelancer_projects.freelancer_id = freelancers.id) as projects_count'),
                DB::raw('(SELECT COUNT(*) FROM freelancer_tasks WHERE freelancer_tasks.freelancer_id = freelancers.id) as tasks_count'),
                DB::raw('(SELECT COALESCE(SUM(agreed_amount), 0) FROM freelancer_projects WHERE freelancer_projects.freelancer_id = freelancers.id) + (SELECT COALESCE(SUM(agreed_amount), 0) FROM freelancer_tasks WHERE freelancer_tasks.freelancer_id = freelancers.id) as total_agreed'),
                DB::raw('(SELECT COALESCE(SUM(paid_amount), 0) FROM freelancer_projects WHERE freelancer_projects.freelancer_id = freelancers.id) + (SELECT COALESCE(SUM(paid_amount), 0) FROM freelancer_tasks WHERE freelancer_tasks.freelancer_id = freelancers.id) as total_paid'),
                DB::raw("(SELECT COALESCE(SUM(GREATEST(0, agreed_amount - paid_amount)), 0) FROM freelancer_projects WHERE freelancer_projects.freelancer_id = freelancers.id AND work_status = 'Completed') + (SELECT COALESCE(SUM(GREATEST(0, agreed_amount - paid_amount)), 0) FROM freelancer_tasks WHERE freelancer_tasks.freelancer_id = freelancers.id AND work_status = 'Completed') as total_pending")
            );

        if ($search = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($search) {
                $w->where('freelancers.freelancer_code', 'like', "%$search%")
                  ->orWhere('freelancers.first_name', 'like', "%$search%")
                  ->orWhere('freelancers.last_name', 'like', "%$search%")
                  ->orWhere('users.email', 'like', "%$search%")
                  ->orWhere('freelancers.phone', 'like', "%$search%")
                  ->orWhere('freelancers.specialization', 'like', "%$search%");
            });
        }
        if ($status = $request->query('status')) {
            $q->where('freelancers.status', $status);
        }

        $freelancers = $q->orderByDesc('freelancers.id')->get();
        $nextCode = CodeGenerator::next('freelancers', 'freelancer_code', 'FRL-', 3, 101);
        $nextProjectCode = CodeGenerator::next('freelancer_projects', 'project_code', 'FRP-', 3, 101);
        $nextTaskCode = CodeGenerator::next('freelancer_tasks', 'task_code', 'FRT-', 3, 101);

        $assignments = DB::table('freelancer_projects')
            ->join('freelancers', 'freelancer_projects.freelancer_id', '=', 'freelancers.id')
            ->leftJoin('freelancer_categories', 'freelancer_projects.freelancer_category_id', '=', 'freelancer_categories.id')
            ->leftJoin('users as assigner', 'freelancer_projects.assigned_by', '=', 'assigner.id')
            ->select(
                'freelancer_projects.*',
                'freelancers.freelancer_code',
                'freelancers.first_name',
                'freelancers.last_name',
                'freelancers.avatar_color',
                'freelancer_categories.name as category_name',
                'freelancer_categories.color as category_color',
                'assigner.name as assigned_by_name'
            )
            ->orderByDesc('freelancer_projects.id')
            ->get();

        $tasks = DB::table('freelancer_tasks')
            ->join('freelancers', 'freelancer_tasks.freelancer_id', '=', 'freelancers.id')
            ->leftJoin('freelancer_projects', 'freelancer_tasks.freelancer_project_id', '=', 'freelancer_projects.id')
            ->leftJoin('freelancer_categories', 'freelancer_tasks.freelancer_category_id', '=', 'freelancer_categories.id')
            ->leftJoin('users as assigner', 'freelancer_tasks.assigned_by', '=', 'assigner.id')
            ->select(
                'freelancer_tasks.*',
                'freelancers.freelancer_code',
                'freelancers.first_name',
                'freelancers.last_name',
                'freelancer_projects.project_code',
                'freelancer_projects.project_name',
                'freelancer_categories.name as category_name',
                'freelancer_categories.color as category_color',
                'assigner.name as assigned_by_name'
            )
            ->orderByDesc('freelancer_tasks.id')
            ->get();

        $categories = DB::table('freelancer_categories')->orderBy('name')->get();

        $allFreelancers = DB::table('freelancers')
            ->select('id', 'freelancer_code', 'first_name', 'last_name', 'status')
            ->orderByDesc('id')
            ->get();

        $selectedFreelancerId = $request->filled('freelancer_id') ? (int) $request->query('freelancer_id') : null;
        if ($selectedFreelancerId && !$allFreelancers->contains('id', $selectedFreelancerId)) {
            $selectedFreelancerId = null;
        }

        $freelancerStats = $this->computeAllStatsMap($allFreelancers);
        $stats = ($selectedFreelancerId && isset($freelancerStats[(string) $selectedFreelancerId]))
            ? $freelancerStats[(string) $selectedFreelancerId]
            : $freelancerStats['all'];

        return view('freelancers.index', compact(
            'freelancers',
            'allFreelancers',
            'assignments',
            'tasks',
            'categories',
            'nextCode',
            'nextProjectCode',
            'nextTaskCode',
            'stats',
            'freelancerStats',
            'selectedFreelancerId',
            'activeSection'
        ));
    }

    private function computeAllStatsMap($allFreelancers): array
    {
        $totalFreelancers = $allFreelancers->count();
        $activeFreelancers = $allFreelancers->where('status', 'Active')->count();

        $projectRows = DB::table('freelancer_projects')
            ->selectRaw("
                freelancer_id,
                COUNT(*) as cnt,
                COALESCE(SUM(agreed_amount), 0) as agreed,
                COALESCE(SUM(paid_amount), 0) as paid,
                COALESCE(SUM(CASE WHEN work_status = 'Completed' THEN GREATEST(0, agreed_amount - paid_amount) ELSE 0 END), 0) as pending
            ")
            ->groupBy('freelancer_id')
            ->get()
            ->keyBy('freelancer_id');

        $taskRows = DB::table('freelancer_tasks')
            ->selectRaw("
                freelancer_id,
                COUNT(*) as cnt,
                COALESCE(SUM(agreed_amount), 0) as agreed,
                COALESCE(SUM(paid_amount), 0) as paid,
                COALESCE(SUM(CASE WHEN work_status = 'Completed' THEN GREATEST(0, agreed_amount - paid_amount) ELSE 0 END), 0) as pending
            ")
            ->groupBy('freelancer_id')
            ->get()
            ->keyBy('freelancer_id');

        $map = [
            'all' => [
                'total' => $totalFreelancers,
                'active' => $activeFreelancers,
                'assigned_projects' => (int) $projectRows->sum('cnt'),
                'assigned_tasks' => (int) $taskRows->sum('cnt'),
                'total_agreed' => (float) $projectRows->sum('agreed') + (float) $taskRows->sum('agreed'),
                'total_paid' => (float) $projectRows->sum('paid') + (float) $taskRows->sum('paid'),
                'total_pending' => (float) $projectRows->sum('pending') + (float) $taskRows->sum('pending'),
            ],
        ];

        foreach ($allFreelancers as $f) {
            $pr = $projectRows->get($f->id);
            $tr = $taskRows->get($f->id);
            $map[(string) $f->id] = [
                'total' => $totalFreelancers,
                'active' => $activeFreelancers,
                'assigned_projects' => (int) ($pr->cnt ?? 0),
                'assigned_tasks' => (int) ($tr->cnt ?? 0),
                'total_agreed' => (float) ($pr->agreed ?? 0) + (float) ($tr->agreed ?? 0),
                'total_paid' => (float) ($pr->paid ?? 0) + (float) ($tr->paid ?? 0),
                'total_pending' => (float) ($pr->pending ?? 0) + (float) ($tr->pending ?? 0),
            ];
        }

        return $map;
    }

    private function computeStats(?int $freelancerId = null): array
    {
        $pq = DB::table('freelancer_projects');
        $tq = DB::table('freelancer_tasks');
        if ($freelancerId) {
            $pq->where('freelancer_id', $freelancerId);
            $tq->where('freelancer_id', $freelancerId);
        }

        $assignedProjects = (clone $pq)->count();
        $assignedTasks = (clone $tq)->count();
        $totalAgreed = (float) (clone $pq)->sum('agreed_amount') + (float) (clone $tq)->sum('agreed_amount');
        $totalPaid = (float) (clone $pq)->sum('paid_amount') + (float) (clone $tq)->sum('paid_amount');
        $totalPending = (float) (clone $pq)->where('work_status', 'Completed')->selectRaw('COALESCE(SUM(GREATEST(0, agreed_amount - paid_amount)), 0) as due')->value('due')
            + (float) (clone $tq)->where('work_status', 'Completed')->selectRaw('COALESCE(SUM(GREATEST(0, agreed_amount - paid_amount)), 0) as due')->value('due');

        return [
            'total' => DB::table('freelancers')->count(),
            'active' => DB::table('freelancers')->where('status', 'Active')->count(),
            'assigned_projects' => $assignedProjects,
            'assigned_tasks' => $assignedTasks,
            'total_agreed' => $totalAgreed,
            'total_paid' => $totalPaid,
            'total_pending' => $totalPending,
        ];
    }

    public function store(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'freelancer_code' => 'required|string|max:20|unique:freelancers,freelancer_code',
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'specialization' => 'nullable|string|max:120',
            'skills' => 'nullable|string|max:500',
            'default_rate' => 'nullable|numeric|min:0',
            'rate_type' => 'nullable|string|max:20',
            'upi_id' => 'nullable|string|max:120',
            'bank_details' => 'nullable|string|max:500',
            'portfolio_link' => 'nullable|url|max:500',
            'address' => 'nullable|string|max:500',
            'joined_date' => 'nullable|date',
            'status' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:6',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($data) {
            $roleId = DB::table('roles')->where('slug', 'freelancer')->value('id');
            $fullName = trim($data['first_name'] . ' ' . ($data['last_name'] ?? ''));
            $isActive = ($data['status'] ?? 'Active') === 'Active';

            $uid = DB::table('users')->insertGetId([
                'role_id' => $roleId,
                'name' => $fullName,
                'email' => $data['email'],
                'password' => Hash::make(!empty($data['password']) ? $data['password'] : 'password'),
                'is_active' => $isActive,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $colors = ['#2563EB', '#7C3AED', '#0891B2', '#16A34A', '#D97706', '#DB2777'];
            DB::table('freelancers')->insert([
                'user_id' => $uid,
                'freelancer_code' => $data['freelancer_code'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'specialization' => $data['specialization'] ?? null,
                'skills' => $data['skills'] ?? null,
                'default_rate' => $data['default_rate'] ?? 0,
                'rate_type' => $data['rate_type'] ?? 'Fixed',
                'upi_id' => $data['upi_id'] ?? null,
                'bank_details' => $data['bank_details'] ?? null,
                'portfolio_link' => $data['portfolio_link'] ?? null,
                'address' => $data['address'] ?? null,
                'joined_date' => $data['joined_date'] ?? now()->toDateString(),
                'status' => $data['status'] ?? 'Active',
                'avatar_color' => $colors[array_rand($colors)],
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $msg = !empty($data['password'])
            ? 'Freelancer registered with login account!'
            : 'Freelancer registered! Default login password: password';

        return redirect()->route('freelancers.index')->with('success', $msg);
    }

    public function show(int $id)
    {
        $this->ensureAdmin();

        $freelancer = DB::table('freelancers')
            ->leftJoin('users', 'freelancers.user_id', '=', 'users.id')
            ->where('freelancers.id', $id)
            ->select('freelancers.*', 'users.email', 'users.last_login_at', 'users.is_active as user_active')
            ->firstOrFail();

        $assignments = DB::table('freelancer_projects')
            ->leftJoin('freelancer_categories', 'freelancer_projects.freelancer_category_id', '=', 'freelancer_categories.id')
            ->leftJoin('users as assigner', 'freelancer_projects.assigned_by', '=', 'assigner.id')
            ->where('freelancer_projects.freelancer_id', $id)
            ->select('freelancer_projects.*', 'freelancer_categories.name as category_name', 'freelancer_categories.color as category_color', 'assigner.name as assigned_by_name')
            ->orderByDesc('freelancer_projects.id')
            ->get();

        $tasks = DB::table('freelancer_tasks')
            ->leftJoin('freelancer_projects', 'freelancer_tasks.freelancer_project_id', '=', 'freelancer_projects.id')
            ->leftJoin('freelancer_categories', 'freelancer_tasks.freelancer_category_id', '=', 'freelancer_categories.id')
            ->leftJoin('users as assigner', 'freelancer_tasks.assigned_by', '=', 'assigner.id')
            ->where('freelancer_tasks.freelancer_id', $id)
            ->select('freelancer_tasks.*', 'freelancer_projects.project_code', 'freelancer_projects.project_name', 'freelancer_categories.name as category_name', 'freelancer_categories.color as category_color', 'assigner.name as assigned_by_name')
            ->orderByDesc('freelancer_tasks.id')
            ->get();

        $categories = DB::table('freelancer_categories')->where('is_active', true)->orderBy('name')->get();

        $payments = DB::table('freelancer_payments')
            ->leftJoin('freelancer_projects', 'freelancer_payments.freelancer_project_id', '=', 'freelancer_projects.id')
            ->leftJoin('freelancer_tasks', 'freelancer_payments.freelancer_task_id', '=', 'freelancer_tasks.id')
            ->leftJoin('users as recorder', 'freelancer_payments.recorded_by', '=', 'recorder.id')
            ->where('freelancer_payments.freelancer_id', $id)
            ->select(
                'freelancer_payments.*',
                DB::raw('COALESCE(freelancer_projects.project_code, freelancer_tasks.task_code) as item_code'),
                DB::raw('COALESCE(freelancer_projects.project_name, freelancer_tasks.task_title) as item_name'),
                'recorder.name as recorded_by_name'
            )
            ->orderByDesc('freelancer_payments.payment_date')
            ->orderByDesc('freelancer_payments.id')
            ->get();

        $nextProjectCode = CodeGenerator::next('freelancer_projects', 'project_code', 'FRP-', 3, 101);
        $nextTaskCode = CodeGenerator::next('freelancer_tasks', 'task_code', 'FRT-', 3, 101);

        return view('freelancers.show', compact('freelancer', 'assignments', 'tasks', 'payments', 'categories', 'nextProjectCode', 'nextTaskCode'));
    }

    public function update(Request $request, int $id)
    {
        $this->ensureAdmin();

        $freelancer = DB::table('freelancers')->where('id', $id)->firstOrFail();
        $emailRule = 'required|email|unique:users,email,' . ($freelancer->user_id ?? 'NULL');

        $data = $request->validate([
            'freelancer_code' => 'required|string|max:20|unique:freelancers,freelancer_code,' . $id,
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'email' => $emailRule,
            'phone' => 'nullable|string|max:30',
            'specialization' => 'nullable|string|max:120',
            'skills' => 'nullable|string|max:500',
            'default_rate' => 'nullable|numeric|min:0',
            'rate_type' => 'nullable|string|max:20',
            'upi_id' => 'nullable|string|max:120',
            'bank_details' => 'nullable|string|max:500',
            'portfolio_link' => 'nullable|url|max:500',
            'address' => 'nullable|string|max:500',
            'joined_date' => 'nullable|date',
            'status' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:6',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($data, $freelancer, $id) {
            $fullName = trim($data['first_name'] . ' ' . ($data['last_name'] ?? ''));
            $isActive = ($data['status'] ?? $freelancer->status) === 'Active';

            if ($freelancer->user_id) {
                $userUpd = [
                    'name' => $fullName,
                    'email' => $data['email'],
                    'is_active' => $isActive,
                    'updated_at' => now(),
                ];
                if (!empty($data['password'])) {
                    $userUpd['password'] = Hash::make($data['password']);
                }
                DB::table('users')->where('id', $freelancer->user_id)->update($userUpd);
            }

            DB::table('freelancers')->where('id', $id)->update([
                'freelancer_code' => $data['freelancer_code'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'specialization' => $data['specialization'] ?? null,
                'skills' => $data['skills'] ?? null,
                'default_rate' => $data['default_rate'] ?? 0,
                'rate_type' => $data['rate_type'] ?? 'Fixed',
                'upi_id' => $data['upi_id'] ?? null,
                'bank_details' => $data['bank_details'] ?? null,
                'portfolio_link' => $data['portfolio_link'] ?? null,
                'address' => $data['address'] ?? null,
                'joined_date' => $data['joined_date'] ?? $freelancer->joined_date,
                'status' => $data['status'] ?? $freelancer->status,
                'notes' => $data['notes'] ?? null,
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Freelancer updated successfully!');
    }

    public function toggleStatus(int $id)
    {
        $this->ensureAdmin();

        $freelancer = DB::table('freelancers')->where('id', $id)->firstOrFail();
        $newStatus = $freelancer->status === 'Active' ? 'Inactive' : 'Active';

        DB::table('freelancers')->where('id', $id)->update([
            'status' => $newStatus,
            'updated_at' => now(),
        ]);

        if ($freelancer->user_id) {
            DB::table('users')->where('id', $freelancer->user_id)->update([
                'is_active' => $newStatus === 'Active',
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', "Freelancer status changed to {$newStatus}.");
    }

    public function destroy(int $id)
    {
        $this->ensureAdmin();

        $freelancer = DB::table('freelancers')->where('id', $id)->firstOrFail();
        DB::transaction(function () use ($freelancer, $id) {
            DB::table('freelancers')->where('id', $id)->delete();
            if ($freelancer->user_id) {
                DB::table('users')->where('id', $freelancer->user_id)->delete();
            }
        });

        return redirect()->route('freelancers.index')->with('success', 'Freelancer and login account removed.');
    }

    public function assignProject(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'freelancer_id' => 'required|exists:freelancers,id',
            'freelancer_category_id' => 'nullable|exists:freelancer_categories,id',
            'project_code' => 'required|string|max:30|unique:freelancer_projects,project_code',
            'project_name' => 'required|string|max:180',
            'client_name' => 'nullable|string|max:180',
            'drive_link' => 'nullable|url|max:500',
            'drive_links' => 'nullable|array',
            'drive_links.*' => 'nullable|url|max:500',
            'role_title' => 'nullable|string|max:120',
            'payment_type' => 'required|string|max:20',
            'qty' => 'nullable|integer|min:1',
            'agreed_amount' => 'required|numeric|min:0',
            'assigned_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'work_status' => 'nullable|string|max:30',
            'scope_notes' => 'nullable|string',
        ]);

        $links = $this->extractDriveLinks($request);

        DB::table('freelancer_projects')->insert([
            'freelancer_id' => $data['freelancer_id'],
            'freelancer_category_id' => $data['freelancer_category_id'] ?: null,
            'project_code' => $data['project_code'],
            'project_name' => $data['project_name'],
            'client_name' => $data['client_name'] ?? null,
            'drive_link' => $links[0] ?? null,
            'drive_links' => !empty($links) ? json_encode($links) : null,
            'assigned_by' => auth()->id(),
            'role_title' => $data['role_title'] ?? null,
            'scope_notes' => $data['scope_notes'] ?? null,
            'payment_type' => $data['payment_type'],
            'qty' => (int) ($data['qty'] ?? 1),
            'agreed_amount' => $data['agreed_amount'],
            'paid_amount' => 0,
            'payment_status' => ((float) $data['agreed_amount'] <= 0) ? 'Paid' : 'Pending',
            'work_status' => $data['work_status'] ?? 'Assigned',
            'assigned_date' => $data['assigned_date'] ?? now()->toDateString(),
            'due_date' => $data['due_date'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $frlUid = DB::table('freelancers')->where('id', $data['freelancer_id'])->value('user_id');
        Notify::user(
            $frlUid ? (int) $frlUid : null,
            'Freelance Project',
            "New Project Assigned: {$data['project_code']} — {$data['project_name']}",
            'Agreed Payment: ₹' . number_format((float) $data['agreed_amount'], 0),
            route('freelancer.portal')
        );

        return back()->with('success', 'Freelance project assigned with payment details!');
    }

    public function updateAssignment(Request $request, int $id)
    {
        $this->ensureAdmin();

        $assignment = DB::table('freelancer_projects')->where('id', $id)->firstOrFail();
        $data = $request->validate([
            'freelancer_category_id' => 'nullable|exists:freelancer_categories,id',
            'project_code' => 'required|string|max:30|unique:freelancer_projects,project_code,' . $id,
            'project_name' => 'required|string|max:180',
            'client_name' => 'nullable|string|max:180',
            'drive_link' => 'nullable|url|max:500',
            'drive_links' => 'nullable|array',
            'drive_links.*' => 'nullable|url|max:500',
            'role_title' => 'nullable|string|max:120',
            'payment_type' => 'required|string|max:20',
            'qty' => 'nullable|integer|min:1',
            'agreed_amount' => 'required|numeric|min:0',
            'work_status' => 'required|string|max:30',
            'due_date' => 'nullable|date',
            'scope_notes' => 'nullable|string',
        ]);

        $paid = (float) $assignment->paid_amount;
        $agreed = (float) $data['agreed_amount'];
        $payStatus = $paid >= $agreed && $agreed > 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Pending');

        $links = $this->extractDriveLinks($request);

        DB::table('freelancer_projects')->where('id', $id)->update([
            'freelancer_category_id' => $data['freelancer_category_id'] ?: null,
            'project_code' => $data['project_code'],
            'project_name' => $data['project_name'],
            'client_name' => $data['client_name'] ?? null,
            'drive_link' => $links[0] ?? null,
            'drive_links' => !empty($links) ? json_encode($links) : null,
            'role_title' => $data['role_title'] ?? null,
            'payment_type' => $data['payment_type'],
            'qty' => (int) ($data['qty'] ?? 1),
            'agreed_amount' => $agreed,
            'payment_status' => $payStatus,
            'work_status' => $data['work_status'],
            'due_date' => $data['due_date'] ?? null,
            'scope_notes' => $data['scope_notes'] ?? null,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Freelance project updated!');
    }

    public function destroyAssignment(Request $request, int $id)
    {
        $this->ensureAdmin();

        $row = DB::table('freelancer_projects')->where('id', $id)->first();
        DB::table('freelancer_projects')->where('id', $id)->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Freelance project assignment removed.',
                'stats' => $this->computeStats(),
                'deleted_freelancer_id' => $row ? (int) $row->freelancer_id : null,
                'freelancer_stats' => $row ? $this->computeStats((int) $row->freelancer_id) : null,
            ]);
        }

        return back()->with('success', 'Freelance project assignment removed.');
    }

    public function recordPayment(Request $request, int $assignmentId)
    {
        $this->ensureAdmin();

        $assignment = DB::table('freelancer_projects')->where('id', $assignmentId)->firstOrFail();
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string|max:40',
            'transaction_ref' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($data, $assignment, $assignmentId) {
            DB::table('freelancer_payments')->insert([
                'freelancer_project_id' => $assignmentId,
                'freelancer_id' => $assignment->freelancer_id,
                'amount' => $data['amount'],
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'transaction_ref' => $data['transaction_ref'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $totalPaid = (float) DB::table('freelancer_payments')
                ->where('freelancer_project_id', $assignmentId)
                ->sum('amount');

            $agreed = (float) $assignment->agreed_amount;
            $payStatus = ($agreed > 0 && $totalPaid >= $agreed)
                ? 'Paid'
                : ($totalPaid > 0 ? 'Partial' : 'Pending');

            DB::table('freelancer_projects')->where('id', $assignmentId)->update([
                'paid_amount' => $totalPaid,
                'payment_status' => $payStatus,
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Freelancer payment recorded!');
    }

    public function portal()
    {
        $user = auth()->user();
        $freelancer = DB::table('freelancers')
            ->leftJoin('users', 'freelancers.user_id', '=', 'users.id')
            ->where('freelancers.user_id', $user->id)
            ->select('freelancers.*', 'users.email')
            ->first();

        if (!$freelancer) {
            return view('freelancers.portal', [
                'freelancer' => null,
                'assignments' => collect(),
                'tasks' => collect(),
                'payments' => collect(),
                'categories' => collect(),
                'nextTaskCode' => '',
                'stats' => [
                    'total_projects' => 0,
                    'total_tasks' => 0,
                    'active_work' => 0,
                    'completed_work' => 0,
                    'total_agreed' => 0,
                    'total_paid' => 0,
                    'total_pending' => 0,
                ],
            ]);
        }

        $assignments = DB::table('freelancer_projects')
            ->leftJoin('freelancer_categories', 'freelancer_projects.freelancer_category_id', '=', 'freelancer_categories.id')
            ->leftJoin('users as assigner', 'freelancer_projects.assigned_by', '=', 'assigner.id')
            ->where('freelancer_projects.freelancer_id', $freelancer->id)
            ->select('freelancer_projects.*', 'freelancer_categories.name as category_name', 'freelancer_categories.color as category_color', 'assigner.name as assigned_by_name')
            ->orderByDesc('freelancer_projects.id')
            ->get();

        $tasks = DB::table('freelancer_tasks')
            ->leftJoin('freelancer_projects', 'freelancer_tasks.freelancer_project_id', '=', 'freelancer_projects.id')
            ->leftJoin('freelancer_categories', 'freelancer_tasks.freelancer_category_id', '=', 'freelancer_categories.id')
            ->leftJoin('users as assigner', 'freelancer_tasks.assigned_by', '=', 'assigner.id')
            ->where('freelancer_tasks.freelancer_id', $freelancer->id)
            ->select('freelancer_tasks.*', 'freelancer_projects.project_code', 'freelancer_projects.project_name', 'freelancer_categories.name as category_name', 'freelancer_categories.color as category_color', 'assigner.name as assigned_by_name')
            ->orderByDesc('freelancer_tasks.id')
            ->get();

        $payments = DB::table('freelancer_payments')
            ->leftJoin('freelancer_projects', 'freelancer_payments.freelancer_project_id', '=', 'freelancer_projects.id')
            ->leftJoin('freelancer_tasks', 'freelancer_payments.freelancer_task_id', '=', 'freelancer_tasks.id')
            ->where('freelancer_payments.freelancer_id', $freelancer->id)
            ->select(
                'freelancer_payments.*',
                DB::raw('COALESCE(freelancer_projects.project_code, freelancer_tasks.task_code) as item_code'),
                DB::raw('COALESCE(freelancer_projects.project_name, freelancer_tasks.task_title) as item_name')
            )
            ->orderByDesc('freelancer_payments.payment_date')
            ->orderByDesc('freelancer_payments.id')
            ->get();

        $totalAgreed = (float) $assignments->sum('agreed_amount') + (float) $tasks->sum('agreed_amount');
        $totalPaid = (float) $assignments->sum('paid_amount') + (float) $tasks->sum('paid_amount');
        $totalPending = (float) $assignments->where('work_status', 'Completed')->sum(fn ($a) => max(0, (float) $a->agreed_amount - (float) $a->paid_amount))
            + (float) $tasks->where('work_status', 'Completed')->sum(fn ($t) => max(0, (float) $t->agreed_amount - (float) $t->paid_amount));

        $stats = [
            'total_projects' => $assignments->count(),
            'total_tasks' => $tasks->count(),
            'active_work' => $assignments->whereIn('work_status', ['Assigned', 'In Progress', 'In Review'])->count()
                + $tasks->whereIn('work_status', ['Assigned', 'In Progress', 'In Review'])->count(),
            'completed_work' => $assignments->where('work_status', 'Completed')->count()
                + $tasks->where('work_status', 'Completed')->count(),
            'total_agreed' => $totalAgreed,
            'total_paid' => $totalPaid,
            'total_pending' => $totalPending,
        ];

        $categories = DB::table('freelancer_categories')
            ->where('is_active', true)
            ->whereIn('category_type', ['Both', 'Task'])
            ->orderBy('name')
            ->get();
        $nextTaskCode = CodeGenerator::next('freelancer_tasks', 'task_code', 'FRT-', 3, 101);

        return view('freelancers.portal', compact('freelancer', 'assignments', 'tasks', 'payments', 'categories', 'nextTaskCode', 'stats'));
    }

    public function storePortalTask(Request $request)
    {
        $freelancer = DB::table('freelancers')->where('user_id', auth()->id())->firstOrFail();

        $data = $request->validate([
            'freelancer_project_id' => 'nullable|integer|exists:freelancer_projects,id',
            'freelancer_category_id' => 'nullable|integer|exists:freelancer_categories,id',
            'task_title' => 'required|string|max:200',
            'priority' => 'required|in:Low,Medium,High,Critical',
            'qty' => 'nullable|integer|min:1',
            'agreed_amount' => 'nullable|numeric|min:0',
            'work_status' => 'nullable|in:Assigned,In Progress,In Review,Completed,On Hold',
            'due_date' => 'nullable|date',
            'description' => 'nullable|string',
            'drive_links' => 'nullable|array',
            'drive_links.*' => 'nullable|url|max:500',
        ]);

        $projectId = null;
        if (!empty($data['freelancer_project_id'])) {
            $ownsProject = DB::table('freelancer_projects')
                ->where('id', (int) $data['freelancer_project_id'])
                ->where('freelancer_id', $freelancer->id)
                ->exists();
            abort_unless($ownsProject, 403, 'Selected project does not belong to your account.');
            $projectId = (int) $data['freelancer_project_id'];
        }

        $qty = max(1, (int) ($data['qty'] ?? 1));
        $categoryId = null;
        $agreedAmount = round((float) ($data['agreed_amount'] ?? 0), 2);

        if (!empty($data['freelancer_category_id'])) {
            $category = DB::table('freelancer_categories')
                ->where('id', (int) $data['freelancer_category_id'])
                ->where('is_active', true)
                ->whereIn('category_type', ['Both', 'Task'])
                ->first();
            abort_unless($category !== null, 422, 'Selected category is invalid or inactive.');
            $categoryId = (int) $category->id;
            if ((float) $category->default_payment > 0) {
                $agreedAmount = round((float) $category->default_payment * $qty, 2);
            }
        }

        $taskCode = CodeGenerator::next('freelancer_tasks', 'task_code', 'FRT-', 3, 101);
        $links = $this->extractDriveLinks($request);
        $workStatus = $data['work_status'] ?? 'Assigned';

        $newTaskId = DB::table('freelancer_tasks')->insertGetId([
            'freelancer_id' => $freelancer->id,
            'freelancer_project_id' => $projectId,
            'freelancer_category_id' => $categoryId,
            'assigned_by' => auth()->id(),
            'task_code' => $taskCode,
            'task_title' => $data['task_title'],
            'priority' => $data['priority'],
            'qty' => $qty,
            'agreed_amount' => $agreedAmount,
            'paid_amount' => 0,
            'payment_status' => $agreedAmount <= 0 ? 'Paid' : 'Pending',
            'work_status' => $workStatus,
            'assigned_date' => now()->toDateString(),
            'due_date' => $data['due_date'] ?? null,
            'completed_at' => $workStatus === 'Completed' ? now() : null,
            'description' => $data['description'] ?? null,
            'drive_links' => !empty($links) ? json_encode($links) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!empty($links)) {
            TaskDetailService::syncUrlsIntoResourceLinks((int) $newTaskId, $projectId, $links, (int) auth()->id());
        }
        TaskDetailService::logActivity('freelancer', (int) $newTaskId, (int) auth()->id(), 'Task Created', "Created freelance task {$taskCode} — {$data['task_title']} ({$workStatus})");

        $fName = trim($freelancer->first_name . ' ' . ($freelancer->last_name ?? ''));
        Notify::admins(
            'Freelance Task',
            "New Task Created: {$taskCode} — {$data['task_title']}",
            "{$fName} added task (₹" . number_format($agreedAmount, 0) . " • Qty: {$qty} • {$workStatus}).",
            route('freelancers.show', $freelancer->id),
            (int) auth()->id()
        );

        return redirect()->route('freelancer.portal')->with('success', "Task {$taskCode} created successfully!");
    }

    public function assignTask(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'freelancer_id' => 'required|exists:freelancers,id',
            'freelancer_project_id' => 'nullable|exists:freelancer_projects,id',
            'freelancer_category_id' => 'nullable|exists:freelancer_categories,id',
            'task_code' => 'required|string|max:30|unique:freelancer_tasks,task_code',
            'task_title' => 'required|string|max:200',
            'priority' => 'required|in:Low,Medium,High,Critical',
            'qty' => 'nullable|integer|min:1',
            'agreed_amount' => 'required|numeric|min:0',
            'assigned_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'work_status' => 'nullable|string|max:30',
            'description' => 'nullable|string',
            'drive_links' => 'nullable|array',
            'drive_links.*' => 'nullable|url|max:500',
        ]);

        $links = $this->extractDriveLinks($request);

        $workStatus = $data['work_status'] ?? 'Assigned';
        $newTaskId = DB::table('freelancer_tasks')->insertGetId([
            'freelancer_id' => $data['freelancer_id'],
            'freelancer_project_id' => $data['freelancer_project_id'] ?: null,
            'freelancer_category_id' => $data['freelancer_category_id'] ?: null,
            'assigned_by' => auth()->id(),
            'task_code' => $data['task_code'],
            'task_title' => $data['task_title'],
            'priority' => $data['priority'],
            'qty' => (int) ($data['qty'] ?? 1),
            'agreed_amount' => $data['agreed_amount'],
            'paid_amount' => 0,
            'payment_status' => ((float) $data['agreed_amount'] <= 0) ? 'Paid' : 'Pending',
            'work_status' => $workStatus,
            'assigned_date' => $data['assigned_date'] ?? now()->toDateString(),
            'due_date' => $data['due_date'] ?? null,
            'completed_at' => $workStatus === 'Completed' ? now() : null,
            'description' => $data['description'] ?? null,
            'drive_links' => !empty($links) ? json_encode($links) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!empty($links)) {
            TaskDetailService::syncUrlsIntoResourceLinks((int) $newTaskId, $data['freelancer_project_id'] ? (int) $data['freelancer_project_id'] : null, $links, (int) auth()->id());
        }
        TaskDetailService::logActivity('freelancer', (int) $newTaskId, (int) auth()->id(), 'Task Assigned', "Assigned task {$data['task_code']} — {$data['task_title']} ({$workStatus})");

        $frlUid = DB::table('freelancers')->where('id', $data['freelancer_id'])->value('user_id');
        Notify::user(
            $frlUid ? (int) $frlUid : null,
            'Freelance Task',
            "New Task Assigned: {$data['task_code']} — {$data['task_title']}",
            'Task Payment: ₹' . number_format((float) $data['agreed_amount'], 0) . ' • Priority: ' . $data['priority'],
            route('freelancer.portal')
        );

        return back()->with('success', 'Task assigned to freelancer with task-basis payment!');
    }

    public function updateTask(Request $request, int $id)
    {
        $this->ensureAdmin();

        $task = DB::table('freelancer_tasks')->where('id', $id)->firstOrFail();
        $data = $request->validate([
            'freelancer_project_id' => 'nullable|exists:freelancer_projects,id',
            'freelancer_category_id' => 'nullable|exists:freelancer_categories,id',
            'task_code' => 'required|string|max:30|unique:freelancer_tasks,task_code,' . $id,
            'task_title' => 'required|string|max:200',
            'priority' => 'required|in:Low,Medium,High,Critical',
            'qty' => 'nullable|integer|min:1',
            'agreed_amount' => 'required|numeric|min:0',
            'work_status' => 'required|string|max:30',
            'due_date' => 'nullable|date',
            'description' => 'nullable|string',
            'drive_links' => 'nullable|array',
            'drive_links.*' => 'nullable|url|max:500',
        ]);

        $links = $this->extractDriveLinks($request);
        $paid = (float) $task->paid_amount;
        $agreed = (float) $data['agreed_amount'];
        $payStatus = $paid >= $agreed && $agreed > 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Pending');

        $completedAt = $data['work_status'] === 'Completed'
            ? (($task->work_status === 'Completed' && !empty($task->completed_at)) ? $task->completed_at : now())
            : null;

        DB::table('freelancer_tasks')->where('id', $id)->update([
            'freelancer_project_id' => $data['freelancer_project_id'] ?: null,
            'freelancer_category_id' => $data['freelancer_category_id'] ?: null,
            'task_code' => $data['task_code'],
            'task_title' => $data['task_title'],
            'priority' => $data['priority'],
            'qty' => (int) ($data['qty'] ?? 1),
            'agreed_amount' => $agreed,
            'payment_status' => $payStatus,
            'work_status' => $data['work_status'],
            'due_date' => $data['due_date'] ?? null,
            'completed_at' => $completedAt,
            'description' => $data['description'] ?? null,
            'drive_links' => !empty($links) ? json_encode($links) : null,
            'updated_at' => now(),
        ]);

        if (!empty($links)) {
            TaskDetailService::syncUrlsIntoResourceLinks($id, $data['freelancer_project_id'] ? (int) $data['freelancer_project_id'] : null, $links, (int) auth()->id());
        }
        $actDesc = $task->work_status !== $data['work_status']
            ? "Updated task and changed status from {$task->work_status} → {$data['work_status']}"
            : 'Updated freelance task details.';
        TaskDetailService::logActivity('freelancer', $id, (int) auth()->id(), 'Task Updated', $actDesc);

        return back()->with('success', 'Freelance task updated!');
    }

    public function destroyTask(Request $request, int $id)
    {
        $this->ensureAdmin();

        $row = DB::table('freelancer_tasks')->where('id', $id)->first();
        DB::table('freelancer_tasks')->where('id', $id)->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Freelance task removed.',
                'stats' => $this->computeStats(),
                'deleted_freelancer_id' => $row ? (int) $row->freelancer_id : null,
                'freelancer_stats' => $row ? $this->computeStats((int) $row->freelancer_id) : null,
            ]);
        }

        return back()->with('success', 'Freelance task removed.');
    }

    public function recordTaskPayment(Request $request, int $taskId)
    {
        $this->ensureAdmin();

        $task = DB::table('freelancer_tasks')->where('id', $taskId)->firstOrFail();
        $data = $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string|max:40',
            'transaction_ref' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($data, $task, $taskId) {
            DB::table('freelancer_payments')->insert([
                'freelancer_project_id' => null,
                'freelancer_task_id' => $taskId,
                'freelancer_id' => $task->freelancer_id,
                'amount' => $data['amount'],
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'transaction_ref' => $data['transaction_ref'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $totalPaid = (float) DB::table('freelancer_payments')
                ->where('freelancer_task_id', $taskId)
                ->sum('amount');

            $agreed = (float) $task->agreed_amount;
            $payStatus = ($agreed > 0 && $totalPaid >= $agreed)
                ? 'Paid'
                : ($totalPaid > 0 ? 'Partial' : 'Pending');

            DB::table('freelancer_tasks')->where('id', $taskId)->update([
                'paid_amount' => $totalPaid,
                'payment_status' => $payStatus,
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Task payment recorded!');
    }

    public function updatePortalTaskStatus(Request $request, int $taskId)
    {
        $freelancer = DB::table('freelancers')->where('user_id', auth()->id())->firstOrFail();
        $task = DB::table('freelancer_tasks')
            ->where('id', $taskId)
            ->where('freelancer_id', $freelancer->id)
            ->firstOrFail();

        $data = $request->validate([
            'work_status' => 'required|in:Assigned,In Progress,In Review,Completed,On Hold',
        ]);

        $completedAt = $data['work_status'] === 'Completed'
            ? (($task->work_status === 'Completed' && !empty($task->completed_at)) ? $task->completed_at : now())
            : null;

        DB::table('freelancer_tasks')->where('id', $task->id)->update([
            'work_status' => $data['work_status'],
            'completed_at' => $completedAt,
            'updated_at' => now(),
        ]);
        TaskDetailService::logActivity('freelancer', (int) $task->id, (int) auth()->id(), 'Status Changed', "Changed status from {$task->work_status} → {$data['work_status']}");

        $fName = trim($freelancer->first_name . ' ' . ($freelancer->last_name ?? ''));
        Notify::admins(
            'Freelance Status',
            "Task {$task->task_code} → {$data['work_status']}",
            "{$fName} updated task \"{$task->task_title}\" to {$data['work_status']}.",
            route('freelancers.show', $freelancer->id),
            (int) auth()->id()
        );

        return back()->with('success', 'Task status updated to ' . $data['work_status'] . '.');
    }

    public function updatePortalWorkStatus(Request $request, int $assignmentId)
    {
        $freelancer = DB::table('freelancers')->where('user_id', auth()->id())->firstOrFail();
        $assignment = DB::table('freelancer_projects')
            ->where('id', $assignmentId)
            ->where('freelancer_id', $freelancer->id)
            ->firstOrFail();

        $data = $request->validate([
            'work_status' => 'required|in:Assigned,In Progress,In Review,Completed,On Hold',
        ]);

        DB::table('freelancer_projects')->where('id', $assignment->id)->update([
            'work_status' => $data['work_status'],
            'updated_at' => now(),
        ]);

        $fName = trim($freelancer->first_name . ' ' . ($freelancer->last_name ?? ''));
        Notify::admins(
            'Freelance Status',
            "Project {$assignment->project_code} → {$data['work_status']}",
            "{$fName} updated project \"{$assignment->project_name}\" to {$data['work_status']}.",
            route('freelancers.show', $freelancer->id),
            (int) auth()->id()
        );

        return back()->with('success', 'Work status updated to ' . $data['work_status'] . '.');
    }

    public function storeCategory(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'name' => 'required|string|max:120|unique:freelancer_categories,name',
            'category_type' => 'required|in:Both,Project,Task',
            'default_payment' => 'required|numeric|min:0',
            'payment_type' => 'required|in:Fixed,Hourly,Milestone',
            'color' => 'nullable|string|max:20',
        ]);

        DB::table('freelancer_categories')->insert([
            'name' => $data['name'],
            'category_type' => $data['category_type'],
            'default_payment' => $data['default_payment'],
            'payment_type' => $data['payment_type'],
            'color' => $data['color'] ?: '#2563EB',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Freelance category added!');
    }

    public function updateCategory(Request $request, int $id)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'name' => 'required|string|max:120|unique:freelancer_categories,name,' . $id,
            'category_type' => 'required|in:Both,Project,Task',
            'default_payment' => 'required|numeric|min:0',
            'payment_type' => 'required|in:Fixed,Hourly,Milestone',
            'color' => 'nullable|string|max:20',
            'is_active' => 'nullable|boolean',
        ]);

        DB::table('freelancer_categories')->where('id', $id)->update([
            'name' => $data['name'],
            'category_type' => $data['category_type'],
            'default_payment' => $data['default_payment'],
            'payment_type' => $data['payment_type'],
            'color' => $data['color'] ?: '#2563EB',
            'is_active' => $request->boolean('is_active', true),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Freelance category updated!');
    }

    public function destroyCategory(int $id)
    {
        $this->ensureAdmin();
        DB::table('freelancer_categories')->where('id', $id)->delete();
        return back()->with('success', 'Freelance category deleted.');
    }
}
