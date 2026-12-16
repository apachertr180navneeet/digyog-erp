<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TodoController extends Controller
{
    private function ensureAdmin(): void
    {
        abort_unless(Auth::user()?->hasRole('admin'), 403, 'Only Admin can access My To-Do List.');
    }

    public function index()
    {
        $this->ensureAdmin();
        $userId = Auth::id();
        $today = Carbon::today('Asia/Kolkata')->toDateString();

        $todos = DB::table('admin_todos')
            ->where('user_id', $userId)
            ->orderBy('is_completed')
            ->orderByRaw("CASE priority WHEN 'Urgent' THEN 1 WHEN 'High' THEN 2 WHEN 'Medium' THEN 3 ELSE 4 END")
            ->orderBy('due_date')
            ->orderByDesc('id')
            ->get();

        $stats = [
            'total' => $todos->count(),
            'pending' => $todos->where('is_completed', false)->count(),
            'completed' => $todos->where('is_completed', true)->count(),
            'overdue' => $todos->filter(fn ($t) => !$t->is_completed && $t->due_date && $t->due_date < $today)->count(),
        ];

        return view('todos.index', compact('todos', 'stats', 'today'));
    }

    public function store(Request $request)
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'notes' => 'nullable|string|max:1000',
            'priority' => 'required|in:Low,Medium,High,Urgent',
            'due_date' => 'nullable|date',
        ]);

        $id = DB::table('admin_todos')->insertGetId([
            'user_id' => Auth::id(),
            'title' => trim($data['title']),
            'notes' => $data['notes'] ?? null,
            'priority' => $data['priority'],
            'due_date' => $data['due_date'] ?? null,
            'is_completed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $id, 'message' => 'To-Do item added!']);
        }

        return back()->with('success', 'To-Do item added!');
    }

    public function update(Request $request, int $id)
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'notes' => 'nullable|string|max:1000',
            'priority' => 'required|in:Low,Medium,High,Urgent',
            'due_date' => 'nullable|date',
        ]);

        DB::table('admin_todos')
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->update([
                'title' => trim($data['title']),
                'notes' => $data['notes'] ?? null,
                'priority' => $data['priority'],
                'due_date' => $data['due_date'] ?? null,
                'updated_at' => now(),
            ]);

        return back()->with('success', 'To-Do item updated!');
    }

    public function toggle(Request $request, int $id)
    {
        $this->ensureAdmin();
        $todo = DB::table('admin_todos')
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $next = !$todo->is_completed;
        DB::table('admin_todos')->where('id', $id)->update([
            'is_completed' => $next,
            'completed_at' => $next ? now() : null,
            'updated_at' => now(),
        ]);

        $msg = $next ? 'Marked as completed!' : 'Marked as pending.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'is_completed' => $next, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    public function destroy(Request $request, int $id)
    {
        $this->ensureAdmin();
        DB::table('admin_todos')
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'To-Do item deleted.']);
        }

        return back()->with('success', 'To-Do item deleted.');
    }
}
