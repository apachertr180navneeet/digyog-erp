<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function index()
    {
        $projects = DB::table('projects')
            ->leftJoin('employees', 'projects.manager_id', '=', 'employees.id')
            ->select('projects.*', DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as manager_name"))
            ->orderByDesc('projects.id')->get();
        $managers = DB::table('employees')->orderBy('first_name')->get();
        return view('projects.index', compact('projects', 'managers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|unique:projects,code',
            'name' => 'required|string|max:180',
            'client_name' => 'required|string|max:180',
            'manager_id' => 'nullable|exists:employees,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date',
            'priority' => 'required|string',
            'status' => 'required|string',
            'budget' => 'nullable|numeric',
            'tech_stack' => 'nullable|string',
        ]);
        $data['created_at'] = now();
        $data['updated_at'] = now();
        $data['progress_percent'] = 0;
        DB::table('projects')->insert($data);
        return back()->with('success', 'Project created successfully!');
    }
}
