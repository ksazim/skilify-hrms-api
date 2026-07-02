<?php

namespace App\Http\Resources\Leave;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use App\Models\CompanyRole;
use App\Models\Employee;

class LeaveRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'policy' => $this->policy,
            'start_date' => $this->start_date,
            'end_date' => $this->start_date,
            'reason' => $this->reason,
            'file' => $this->file,
            'status' => $this->status,
            'approval_hierchy' => $this->approvalAuthority()
        ];
    }

    private function approvalAuthority()
    {
        $user = auth()->user();
        $employee = Employee::with(['department','jobDetail'])->where('user_id', auth()->id())->first();

        $hierchy = $this->policy?->hierchy->first();
        
        if($user->hasRole('admin') || $user->hasRole('HR Manager') || $user->hasRole('Super Administrator')) {
            if($this->approvals->count() > 0) {
                foreach($this->policy?->hierchy as $key => $value) {
                    return $value->companyRole?->department_id;
                    if($value->companyRole?->department_id == $employee->jobDetail?->department_id) {
                        if($hierchy?->role_id == $employee?->jobDetail?->company_role_id) {
                            return true;
                        }
                    } 
                    break;
                }
            }

            if($hierchy?->role_id == $employee?->jobDetail?->company_role_id) {
                return true;
            }
            return false;
        }
        return false;
    }

    private function matchDepartment()
    {
        $adminDepartment = '';
        $employeeDepartment = '';
    }
}
