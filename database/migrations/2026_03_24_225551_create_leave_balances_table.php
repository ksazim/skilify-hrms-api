<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_policy_id')->constrained()->cascadeOnDelete();
            $table->year('year');
            $table->integer('total_allocated');
            $table->integer('used')->default(0);
            $table->integer('remaining');
            $table->integer('carried_forward')->default(0);
            $table->timestamps();

            $table->unique(['employee_id', 'leave_policy_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
