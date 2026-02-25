<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CreateTenantsTable
 * 
 * Migration to create the tenants table in the central database.
 * This table stores information about each tenant in the system.
 */
return new class extends Migration
{
    /**
     * Run the migrations
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            // Primary key
            $table->id();

            // Tenant identification
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('domain')->nullable()->unique();

            // Database configuration
            $table->string('database_name')->unique();

            // Status
            $table->boolean('is_active')->default(true)->index();

            // Metadata (JSON)
            $table->json('metadata')->nullable();

            // Timestamps
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['slug', 'is_active']);
            $table->index(['domain', 'is_active']);
        });
    }

    /**
     * Reverse the migrations
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
