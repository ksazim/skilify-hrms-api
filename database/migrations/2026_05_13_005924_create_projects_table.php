<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('manager_id')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete();

            $table->string('name');

            $table->text('description')->nullable();

            $table->string('category')->nullable();

            $table->enum('priority', [
                'low',
                'medium',
                'high',
                'critical'
            ])->default('medium');

            $table->date('start_date')->nullable();

            $table->date('end_date')->nullable();

            $table->decimal('budget', 12, 2)
                ->default(0);

            $table->integer('progress')
                ->default(0);

            $table->string('thumbnail')
                ->nullable();

            $table->enum('status', [
                'active',
                'on_hold',
                'completed',
                'cancelled'
            ])->default('active');

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */

            $table->index([
                'company_id',
                'status'
            ]);

            $table->index([
                'company_id',
                'priority'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
