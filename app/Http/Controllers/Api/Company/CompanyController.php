<?php

namespace App\Http\Controllers\Api\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator; 
use App\Models\Company;

use App\Http\Resources\Company\CompanyResource;

class CompanyController extends Controller
{
    public function list(Request $request)
    {
        try {
            // Get pagination parameters
            $page = $request->input('page', 1);
            $limit = $request->input('limit', 10);
            
            // Build query
            $query = Company::query();
            
            // Apply filters if provided
            if ($request->has('search')) {
                $query->where('name', 'like', '%' . $request->search . '%');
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
            $paginated = $query->with(['departments', 'branches', 'roles'])->paginate($limit, ['*'], 'page', $page);
            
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
            $user = Company::with(['departments', 'branches', 'roles'])->find($id);

            if (!$user) {
                return response()->json([
                    'message' => "User not found"
                ], 404);
            }

            return response()->json(new CompanyResource($user), 200);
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
            'status'     => 'required',
        ]);

        if($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);  // Changed to 422 for validation errors
        }

        try {
            $filePath = '';

            if ($request->hasFile('logo')) {
                $filePath = uploadFile($request->file('logo'), 'company');
            }

            $user = Company::create([
                'name'            => $request->name, 
                'legal_name'      => $request->legal_name, 
                'industry'        => $request->industry, 
                'founded_year'    => $request->founded_year, 
                'company_size'    => $request->company_size,
                'email'           => $request->email, 
                'phone'           => $request->phone, 
                'fax'             => $request->fax, 
                'website'         => $request->website,
                'address'         => $request->address, 
                'city'            => $request->city, 
                'state'           => $request->state, 
                'country'         => $request->country, 
                'postal_code'     => $request->postal_code,
                'registration_no' => $request->registration_no, 
                'tax_id'          => $request->tax_id, 
                'bin'             => $request->bin,
                'logo'            => $filePath, 
                'brand_color'     => $request->brand_color, 
                'description'     => $request->description, 
                'status'          => $request->status
            ]);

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
            'status'     => 'required',
        ]);

        if($validate->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validate->errors()
            ], 422);
        }

        try {
            $item = Company::find($id); 

            if(!$item) {
                return response()->json([
                    'message'  => 'Service not found'
                ], 404);    
            }

            $filePath = $item->logo;

            if ($request->hasFile('logo')) {
                $filePath = uploadFile($request->file('logo'), 'company');
            }

            $item->update([
                'name'            => $request->name, 
                'legal_name'      => $request->legal_name, 
                'industry'        => $request->industry, 
                'founded_year'    => $request->founded_year, 
                'company_size'    => $request->company_size,
                'email'           => $request->email, 
                'phone'           => $request->phone, 
                'fax'             => $request->fax, 
                'website'         => $request->website,
                'address'         => $request->address, 
                'city'            => $request->city, 
                'state'           => $request->state, 
                'country'         => $request->country, 
                'postal_code'     => $request->postal_code,
                'registration_no' => $request->registration_no, 
                'tax_id'          => $request->tax_id, 
                'bin'             => $request->bin,
                'logo'            => $filePath, 
                'brand_color'     => $request->brand_color, 
                'description'     => $request->description, 
                'status'          => $request->status
            ]);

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
            $item = Company::find($id);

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
