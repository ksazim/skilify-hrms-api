<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 
        'legal_name', 
        'industry', 
        'founded_year', 
        'company_size',
        'email', 
        'phone', 
        'fax', 
        'website',
        'address', 
        'city', 
        'state', 
        'country', 
        'postal_code',
        'registration_no', 
        'tax_id', 
        'bin',
        'logo', 
        'brand_color', 
        'description', 
        'status',
    ];
 
    protected $casts = [
        'founded_year' => 'integer',
    ];
 
    // ── Appends ──────────────────────────────────────────────────────────────
 
    protected $appends = ['logo_url'];
 
    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo
            ? asset('storage/' . $this->logo)
            : null;
    }
 
    // ── Relationships ─────────────────────────────────────────────────────────
 
    /** Employees who belong to this company */
    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
 
    /** Branches under this company */
    public function branches()
    {
        return $this->hasMany(Branch::class);
    }
 
    /** Departments under this company */
    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    /** Departments under this company */
    public function roles()
    {
        return $this->hasMany(CompanyRole::class);
    }
 
    // ── Scopes ────────────────────────────────────────────────────────────────
 
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
