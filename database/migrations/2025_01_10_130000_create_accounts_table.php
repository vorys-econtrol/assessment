<?php

declare(strict_types=1);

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
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('status')->default('active')->index(); // active, inactive, suspended
            $table->timestamp('last_active_at')->nullable()->index(); // For active accounts calculation
            $table->timestamps();
            $table->softDeletes();

            // Composite index for active accounts query
            $table->index(['status', 'last_active_at'], 'accounts_status_active_idx');
            // Index for account lookups
            $table->index(['id', 'status'], 'accounts_id_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
