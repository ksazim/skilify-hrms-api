<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator; 
use App\Models\User;
use Hash;
use App\Http\Resources\UserResource;

class UserController extends Controller
{
    public function list(Request $request)
    {
        try {
            // Get pagination parameters
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            
            // Build query
            $query = User::with('roles');
            
            // Apply filters if provided
            if ($request->has('search')) {
                $query->where('name', 'like', '%' . $request->search . '%');
            }
            
            if ($request->has('category')) {
                $query->where('category', $request->category);
            }
            
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }
            
            if ($request->has('date')) {
                $query->whereDate('created_at', $request->date);
            }
            
            // Apply sorting
            $sortBy = $request->input('sort_by', 'created_at');
            $sortOrder = $request->input('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);
            
            // Paginate results
            $paginated = $query->paginate($limit, ['*'], 'page', $page);
            
            // Format response to match frontend expectations
            return response()->json([
                'list' => $paginated->items(),
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'total_pages' => $paginated->lastPage(),
                    'total' => $paginated->total(),
                    'per_page' => $paginated->perPage()
                ]
            ], 200);
        } catch(\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage()
            ], 500);
        }
    }

    public function single(string $id)
    {
        try {
            $user = User::with('roles')->find($id);

            if (!$user) {
                return response()->json([
                    'message' => "User not found"
                ], 404);
            }

            return response()->json(new UserResource($user), 200);
            // Load roles relationship

        } catch (\Exception $e) {
            return response()->json([
                'message' => "Internal Server Error: " . $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        // FIX: Proper validation
        $validate = Validator::make($request->all(), [
            'name'       => 'required',
            'email'      => 'required',
            'phone'      => 'required',
            'status'     => 'required',
            'password'   => 'required'
        ]);

        if($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);  // Changed to 422 for validation errors
        }

        try {
            $filePath = '';

            if ($request->hasFile('photo')) {
                $filePath = uploadFile($request->file('photo'), 'user');
            }

            $user = User::create([
                'name'     => $request->name,
                'photo'    => $filePath,
                'email'    => $request->email,
                'phone'    => $request->phone,
                'status'   => $request->status,
                'password' => Hash::make($request->password)
            ]);

            $user->assignRole($request->role); 

            return response()->json([
                'message' => "User created successfully!",
                'data' => $user
            ], 200);
        } catch(\Exception $e) {
            return response()->json([
                'message' => "Internal Server Error: " . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validate = Validator::make($request->all(), [
            'name'       => 'required',
            'email'      => 'required',
            'phone'      => 'required',
            'status'     => 'required',
        ]);

        if($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);
        }

        try {
            $item = User::find($id); 

            if(!$item) {
                return response()->json([
                    'message'  => 'Service not found'
                ], 404);    
            }

            $filePath = $item->photo;

            if ($request->hasFile('photo')) {
                $filePath = uploadFile($request->file('photo'), 'user');
            }

            $item->update([
                'name'     => $request->name,
                'photo'    => $filePath,
                'email'    => $request->email,
                'phone'    => $request->phone,
                'status'   => $request->status,
                'password' => Hash::make($request->password)
            ]);

            $item->syncRoles([$request->role]); 

            return response()->json([
                'message' => "Service updated successfully!",
                'data' => $item
            ], 200);
        } catch(\Exception $e) {
            return response()->json([
                'message' => "Internal Server Error: " . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $item = User::find($id);

            if(!$item) {
                return response()->json([
                    'message'  => 'Service not found'
                ], 404);    
            }

            $item->delete();

            return response()->json([
                'message' => "Service deleted successfully!"
            ], 200);
        } catch(\Exception $e) {
            return response()->json([
                'message' => "Internal Server Error: " . $e->getMessage()
            ], 500);
        }
    }
}
