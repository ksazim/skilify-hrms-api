<?php

namespace App\Http\Controllers\Api\Project;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProjectContributor;

class ProjectContributorController extends Controller
{
    public function index(Request $request, $projectId)
    {
        // ← fixed typo: was 'project_d'
        // ← fixed eager load: added 'employee' relationship
        $query = ProjectContributor::with(['project', 'employee'])
            ->where('project_id', $projectId);

        if ($request->status) $query->where('status', $request->status);

        $query->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc');

        $contributors = $query->paginate($request->limit ?? 100);

        return response()->json([
            'contributors' => $contributors->items(),    // ← clear "contributors" key
            'pagination'   => [
                'current_page' => $contributors->currentPage(),
                'total_pages'  => $contributors->lastPage(),
                'total'        => $contributors->total(),
                'per_page'     => $contributors->perPage(),
            ],
        ]);
    }

    public function myProjects(Request $request)
    {
        $query = ProjectContributor::with(['project', 'employee'])
            ->whereHas('employee', function ($q) {
                $q->where('user_id', auth()->id());
            });

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $query->orderBy($request->sort_by ?? 'created_at', $request->sort_order ?? 'desc');

        $contributors = $query->paginate($request->limit ?? 100);

        return response()->json([
            'contributors' => $contributors->items(),
            'pagination'   => [
                'current_page' => $contributors->currentPage(),
                'total_pages'  => $contributors->lastPage(),
                'total'        => $contributors->total(),
                'per_page'     => $contributors->perPage(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'company_id'  => 'required',
            'project_id'  => 'required',
            'employee_id' => 'required',
            'role'        => 'required',
            'status'      => 'required',
            // ← fixed: optional fields are now nullable, not required
            'progress'     => 'nullable|integer|min:0|max:100',
            'note'         => 'nullable|string',
            'started_at'   => 'nullable|date',
            'completed_at' => 'nullable|date',
        ]);

        $contributor = ProjectContributor::create([
            'company_id'   => $request->company_id,
            'project_id'   => $request->project_id,
            'employee_id'  => $request->employee_id,
            'role'         => $request->role,
            'status'       => $request->status,
            'progress'     => $request->progress ?? 0,
            'note'         => $request->note,
            'started_at'   => $request->started_at,
            'completed_at' => $request->completed_at,
        ]);

        return response()->json([
            'message'     => 'Contributor added successfully',
            'contributor' => $contributor,
        ]);
    }

    public function show($id)
    {
        $contributor = ProjectContributor::with(['employee'])
            ->where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        return response()->json($contributor);
    }

    public function update(Request $request, $id)
    {
        $contributor = ProjectContributor::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $request->validate([
            'company_id'   => 'required',
            'project_id'   => 'required',
            'employee_id'  => 'required',
            'role'         => 'required',
            'status'       => 'required',
            'progress'     => 'nullable|integer|min:0|max:100',
            'note'         => 'nullable|string',
            'started_at'   => 'nullable|date',
            'completed_at' => 'nullable|date',
        ]);

        $contributor->update([
            'company_id'   => $request->company_id,
            'project_id'   => $request->project_id,
            'employee_id'  => $request->employee_id,
            'role'         => $request->role,
            'status'       => $request->status,
            'progress'     => $request->progress ?? 0,
            'note'         => $request->note,
            'started_at'   => $request->started_at,
            'completed_at' => $request->completed_at,
        ]);

        return response()->json([
            'message'     => 'Contributor updated successfully',
            'contributor' => $contributor,
        ]);
    }

    public function destroy($id)
    {
        $contributor = ProjectContributor::where('company_id', auth()->user()->company_id)
            ->findOrFail($id);

        $contributor->delete();

        return response()->json(['message' => 'Contributor removed successfully']);
    }
}