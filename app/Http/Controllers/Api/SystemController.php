<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Spatie\Permission\Models\Role;
use App\Models\Company;
use App\Models\Branch;
use App\Models\CompanyRole;
use App\Models\Department;
use App\Models\LeavePolicy;
use App\Models\Employee;
use App\Models\LeavePolicyAssignment;
use App\Models\CompanyEmployee;

use App\Http\Resources\SystemResource;

class SystemController extends Controller
{
    public function roles()
    {
        return response()->json([
            'countries' => SystemResource::collection(Role::get())
        ], 200);
    }

    public function companies()
    {
        return response()->json([
            'companies' => SystemResource::collection(Company::get())
        ], 200);
    }

    public function branches($companyId)
    {
        return response()->json([
            'branches' => SystemResource::collection(Branch::where('company_id', $companyId)->get())
        ], 200);
    }

    public function departments($companyId, $branchId)
    {
        return response()->json([
            'departments' => 
                   SystemResource::collection(
                    Department::where('company_id', $companyId)
                    ->where('company_id', $companyId)
                    ->where('branch_id', $branchId)
                    ->get())
        ], 200);
    }

    public function positions($companyId)
    {
        return response()->json([
            'positions' => SystemResource::collection(CompanyRole::where('company_id', $companyId)->get())
        ], 200);
    }

    public function leavePolicies($companyId)
    {
        return response()->json([
            'policies' => SystemResource::collection(LeavePolicy::where('company_id', $companyId)->get())
        ], 200);
    }

    public function leavePoliciesByEmployee()
    {
        $employee = Employee::where('user_id', auth()->id())->first();

        if (!$employee) {
            return response()->json([
                'message' => 'Employee not found'
            ], 404);
        }

        $assignments = LeavePolicyAssignment::with('policy')
            ->where('employee_id', $employee->id)
            ->get();

        // Extract only policies
        $policies = $assignments->pluck('policy')->filter();

        return response()->json([
            'policies' => SystemResource::collection($policies)
        ], 200);
    }

    public function employeeByCompany($companyId)
    {
        try {
            $employees = CompanyEmployee::with('employee.user')->where('company_id', $companyId)->get();

            return response()->json([
                'employee' => SystemResource::collection($employees)
            ], 200);
        } catch(\Exception $e) {
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
            ], 500);
        }
    }
}
