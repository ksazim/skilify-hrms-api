<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;

use App\Models\Announcement;

class AnnouncementController extends Controller
{
    public function list(Request $request)
    {
        try {
            $page  = $request->input('page',  1);
            $limit = $request->input('limit', 10);

            $query = Announcement::query();

            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('name', 'like', '%' . $search . '%');
                });
            }

            if ($request->filled('status')) {
                // FIX: status lives on the employees table, not users
                $query->where('status', $request->status);
            }

            if ($request->filled('date')) {
                $query->whereDate('created_at', $request->date);
            }

            if ($request->filled('sort_by')) {
                $order = $request->input('sort_order', 'desc');
                $query->orderBy($request->sort_by, $order);
            } else {
                $query->latest();
            }

            $paginated = $query->paginate($limit, ['*'], 'page', $page);

            return response()->json([
                'list' => $paginated->items(),
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'total_pages'  => $paginated->lastPage(),
                    'total'        => $paginated->total(),
                    'per_page'     => $paginated->perPage(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // SINGLE
    // ─────────────────────────────────────────────────────────────────
    public function single($id)
    {
        try {
            $announcement = Announcement::find($id);

            if (!$announcement) {
                return response()->json(['message' => 'Announcement not found'], 404);
            }

            return response()->json($announcement, 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function announcements()
    {
        try {
            $announcement = Announcement::where('status', 'active')->orderBy('created_at', 'DESC')->get();

            if (!$announcement) {
                return response()->json(['message' => 'No announcement was found'], 404);
            }

            return response()->json($announcement, 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    public function store(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'name' => 'required',
            'details' => 'required'
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);
        }

        try {

            $filePath = '';

            if ($request->hasFile('attachment')) {
                $filePath = uploadFile($request->file('attachment'), 'announcement');
            }

            $announcement = Announcement::create([
                'name' => $request->name,
                'details' => json_encode($request->details),
                'attachment' => $filePath,
                'status' => 'active'
            ]);

            return response()->json([
                'message' => 'Announcement created successfully',
                'data' => $announcement
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validate = Validator::make($request->all(), [
            'name' => 'required',
            'details' => 'required'
        ]);

        if ($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);
        }

        try {
            $announcement = Announcement::find($id);

            if (!$announcement) {
                return response()->json(['message' => 'Announcement not found'], 404);
            }

            $filePath = $announcement->attachment;

            if ($request->hasFile('attachment')) {
                $filePath = uploadFile($request->file('attachment'), 'announcement');
            }

            $announcement->update([
                'name' => $request->name,
                'details' => json_encode($request->details),
                'attachment' => $filePath,
                'status' => $request->status
            ]);

            return response()->json([
                'message' => 'Announcement updated successfully',
                'data' => $announcement
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function destroy($id)
    {
        try {
            $announcement = Announcement::findOrFail($id);

            $announcement->delete();

            return response()->json([
                'status' => true,
                'message' => 'Announcement deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
