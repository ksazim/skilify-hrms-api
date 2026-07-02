<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->casecadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->casecadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->casecadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->casecadeOnDelete();
            $table->foreignId('company_role_id')->constrained('company_roles')->casecadeOnDelete();
            $table->foreignId('reporting_manager_id')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete();

            $table->enum('work_type', ['on-site','remote','hybrid'])->nullable();
            $table->string('office_location')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_employees');
    }
};
