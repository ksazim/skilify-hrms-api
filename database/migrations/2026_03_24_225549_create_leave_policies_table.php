<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', ['Annual Leave', 'Sick Leave', 'Casual Leave', 'Maternity Leave',
      'Paternity Leave', 'Unpaid Leave', 'Compensatory Leave', 'Emergency Leave', 'Other']);
            $table->integer('days_per_year');
            $table->integer('approval_hierarchy_level')->nullable();
            $table->integer('carry_forward_limit')->default(0);
            $table->boolean('is_paid')->default(true);
            $table->enum('gender_specific', ['male','female','all'])->default('all');
            $table->boolean('requires_approval')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_policies');
    }
};
