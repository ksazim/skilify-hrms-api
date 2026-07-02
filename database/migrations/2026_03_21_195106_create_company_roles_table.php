<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->casecadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->casecadeOnDelete();
            $table->string('name');
            $table->enum('type', ['admin', 'general']);
            $table->string('abbreviation')->nullable();
            $table->text('details', 255)->nullable();
            $table->integer('hierarchy')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_roles');
    }
};
