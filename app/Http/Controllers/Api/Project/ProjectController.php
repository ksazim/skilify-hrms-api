<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller
{
    public function index(Request $request, $companyId)
    {
        $query = Project::with(['tasks', 'employees'])->where('company_id', $companyId);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->search . '%')
                  ->orWhere('description', 'LIKE', '%' . $request->search . '%');
            });
        }

        if ($request->status)   $query->where('status', $request->status);
        if ($request->priority) $query->where('priority', $request->priority);
        if ($request->date)     $query->whereDate('start_date', $request->date);

        $query->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc');

        $projects = $query->paginate($request->limit ?? 10);

        return response()->json([
            'projects'   => $projects->items(),
            'pagination' => [
                'current_page' => $projects->currentPage(),
                'total_pages'  => $projects->lastPage(),
                'total'        => $projects->total(),
                'per_page'     => $projects->perPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'company_id'  => 'required|exists:companies,id',
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => 'required',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date',
            'budget'      => 'nullable|numeric',
            'manager_id'  => 'nullable|exists:employees,id',
            'thumbnail'   => 'nullable|image|max:2048',
            'status'      => 'required',
        ]);

        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('projects', 'public');
        }

        $project = Project::create([
            'company_id'  => $request->company_id,   // ← fixed: use request value
            'manager_id'  => $request->manager_id,
            'name'        => $request->name,
            'description' => $request->description,
            'category'    => $request->category,
            'priority'    => $request->priority,
            'start_date'  => $request->start_date,
            'end_date'    => $request->end_date,
            'budget'      => $request->budget ?? 0,
            'progress'    => 0,
            'thumbnail'   => $thumbnailPath,
            'status'      => $request->status,
        ]);

        return response()->json([
            'message' => 'Project created successfully',
            'project' => $project,
        ]);
    }

    public function show($id)
    {
        $project = Project::with(['manager.user'])
            ->where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        return response()->json($project);
    }

    public function update(Request $request, $id)
    {
        $project = Project::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'category'    => 'nullable|string|max:255',
            'priority'    => 'required',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date',
            'budget'      => 'nullable|numeric',
            'manager_id'  => 'nullable|exists:employees,id',
            'thumbnail'   => 'nullable|image|max:2048',
            'status'      => 'required',
        ]);

        if ($request->hasFile('thumbnail')) {
            if ($project->thumbnail) Storage::disk('public')->delete($project->thumbnail);
            $project->thumbnail = $request->file('thumbnail')->store('projects', 'public');
        }

        $project->update([
            'manager_id'  => $request->manager_id,
            'name'        => $request->name,
            'description' => $request->description,
            'category'    => $request->category,
            'priority'    => $request->priority,
            'start_date'  => $request->start_date,
            'end_date'    => $request->end_date,
            'budget'      => $request->budget ?? 0,
            'status'      => $request->status,
        ]);

        return response()->json([
            'message' => 'Project updated successfully',
            'project' => $project,
        ]);
    }

    public function destroy($id)
    {
        $project = Project::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        if ($project->thumbnail) Storage::disk('public')->delete($project->thumbnail);

        $project->delete();

        return response()->json(['message' => 'Project deleted successfully']);
    }
}