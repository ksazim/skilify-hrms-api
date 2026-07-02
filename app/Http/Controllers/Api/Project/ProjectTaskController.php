<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProjectTask;
use App\Models\ProjectContributorTask;

class ProjectTaskController extends Controller
{
    public function index(Request $request, $projectId)
    {
        $query = ProjectTask::with(['project', 'employee'])->where('project_id', $projectId);

        if ($request->status) $query->where('status', $request->status);
        if ($request->date)   $query->whereDate('created_at', $request->date);

        $query->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc');

        $tasks = $query->paginate($request->limit ?? 100);

        return response()->json([
            'tasks'      => $tasks->items(),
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
            'company_id' => 'required',
            'project_id' => 'required',
            'task'       => 'required|string',
            'status'     => 'required',
        ]);

        $task = ProjectTask::create([
            'company_id'  => $request->company_id,
            'project_id'  => $request->project_id,
            'task'        => $request->task,
            'status'      => $request->status,
        ]);

        ProjectContributorTask::create([
            'company_id'     => $request->company_id,
            'project_id'     => $request->project_id,
            'contributor_id' => $request->employee_id,
            'assigned_task'  => $request->task,
            'deadline'       => $request->deadline ?? null,
            'status'         => $request->status,
        ]);
        
        return response()->json([
            'message' => 'Task created successfully',
            'task'    => $task,
        ]);
    }

    public function show($id)
    {
        $task = ProjectTask::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        return response()->json($task);
    }

    public function update(Request $request, $id)
    {
        $task = ProjectTask::findOrFail($id);

        $request->validate([
            'company_id'     => 'required',
            'project_id'     => 'required',
            'task'           => 'required|string',
            'status'         => 'required',
        ]);

        $task->update([
            'company_id' => $request->company_id,
            'project_id' => $request->project_id,
            'task'       => $request->task,
            'status'     => $request->status,
        ]);

        ProjectContributorTask::updateOrCreate(
            [
                'project_id'     => $request->project_id,
                'contributor_id' => $request->employee_id,
            ],
            [
                'company_id'    => $request->company_id,
                'assigned_task' => $request->task,
                'deadline'      => $request->deadline ?? null,
                'status'        => $request->status,
            ]
        );

        return response()->json([
            'message' => 'Task updated successfully',
            'task'    => $task,
        ]);
    }

    public function destroy($id)
    {
        $task = ProjectTask::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        // Remove matching contributor task if one exists
        if ($task->employee_id) {
            $contributor = \App\Models\ProjectContributor::where('project_id', $task->project_id)
                ->where('employee_id', $task->employee_id)
                ->first();

            if ($contributor) {
                ProjectContributorTask::where('project_id', $task->project_id)
                    ->where('employee_id', $task->employee_id)
                    ->where('contributor_id', $contributor->id)
                    ->where('assigned_task', $task->task)
                    ->delete();
            }
        }

        $task->delete();

        return response()->json(['message' => 'Task deleted successfully']);
    }
}