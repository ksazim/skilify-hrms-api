<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            // Basic info
            $table->string('name', 150)->unique();
            $table->string('legal_name', 200)->nullable();
            $table->string('industry', 100)->nullable()->index();
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->string('company_size', 20)->nullable();   // e.g. "51–200"
 
            // Contact
            $table->string('email', 150)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('fax', 30)->nullable();
            $table->string('website', 255)->nullable();
 
            // Address
            $table->string('address', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('country', 100)->nullable()->index();
            $table->string('postal_code', 20)->nullable();
 
            // Legal / Tax
            $table->string('registration_no', 100)->nullable();
            $table->string('tax_id', 100)->nullable();
            $table->string('bin', 100)->nullable();
 
            // Branding
            $table->string('logo')->nullable();              // storage path
            $table->string('brand_color', 20)->nullable();   // hex e.g. #C9A96E
            $table->text('description')->nullable();
 
            // Status
            $table->enum('status', ['active', 'inactive'])->default('active')->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
