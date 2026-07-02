<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->integer('form_step')->nullable();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->date('dob')->nullable();
            $table->string('blood_group')->nullable();
            $table->string('employee_id')->unique();
            $table->string('nid')->nullable();
            $table->enum('marital_status', ['married', 'single', 'widowed', 'divorced'])->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'intern'])->nullable()->default('full_time');
            $table->date('joining_date')->nullable();
            $table->date('probation_end_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'resigned', 'terminated'])->nullable()->default('active');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
