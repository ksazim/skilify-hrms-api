<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name'); 
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('grace_time_late')->default(0); 
            $table->integer('grace_time_early')->default(0); 
            $table->integer('overtime_after')->default(0);
            $table->boolean('is_night_shift')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_shifts');
    }
};
