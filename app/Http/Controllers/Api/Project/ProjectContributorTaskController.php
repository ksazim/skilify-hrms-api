<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProjectContributorTask;

class ProjectContributorTaskController extends Controller
{
    public function index(Request $request, $projectId, $contributorId)
    {
        $tasks = ProjectContributorTask::with(['project'])
            ->where('project_id', $projectId)
            ->where('contributor_id', $contributorId)   // filter by contributor
            ->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc')
            ->paginate($request->limit ?? 100);

        return response()->json([
            'tasks'      => $tasks->items(),             // ← clear "tasks" key
            'pagination' => [
                'current_page' => $tasks->currentPage(),
                'total_pages'  => $tasks->lastPage(),
                'total'        => $tasks->total(),
                'per_page'     => $tasks->perPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'company_id'     => 'required',
            'project_id'     => 'required',
            'employee_id'    => 'required',
            'contributor_id' => 'required',              // ← added: was missing
            'assigned_task'  => 'required|string',
            'deadline'       => 'nullable|date',         // ← relaxed: nullable
        ]);

        $task = ProjectContributorTask::create([
            'company_id'     => $request->company_id,
            'project_id'     => $request->project_id,
            'employee_id'    => $request->employee_id,
            'contributor_id' => $request->contributor_id, // ← fixed: now saved
            'assigned_task'  => $request->assigned_task,
            'deadline'       => $request->deadline,
        ]);

        return response()->json([
            'message' => 'Task assigned successfully',
            'task'    => $task,
        ]);
    }

    public function show($id)
    {
        $task = ProjectContributorTask::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        return response()->json($task);
    }

    public function update(Request $request, $id)
    {
        $task = ProjectContributorTask::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $request->validate([
            'company_id'    => 'required',
            'project_id'    => 'required',
            'employee_id'   => 'required',
            'assigned_task' => 'required|string',
            'deadline'      => 'nullable|date',
        ]);

        $task->update([
            'company_id'    => $request->company_id,
            'project_id'    => $request->project_id,
            'employee_id'   => $request->employee_id,
            'assigned_task' => $request->assigned_task,
            'deadline'      => $request->deadline,
        ]);

        return response()->json([
            'message' => 'Task updated successfully',
            'task'    => $task,
        ]);
    }

    public function destroy($id)
    {
        $task = ProjectContributorTask::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $task->delete();

        return response()->json(['message' => 'Task deleted successfully']);
    }
}