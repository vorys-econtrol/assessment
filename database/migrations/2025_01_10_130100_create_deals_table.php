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
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('accounts')->onDelete('cascade')->index();
            $table->string('name');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('stage')->default('prospecting')->index(); // prospecting, negotiation, closed_won, closed_lost
            $table->string('status')->default('open')->index(); // open, closed, lost
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Composite indexes for efficient queries
            $table->index(['status', 'deleted_at'], 'deals_status_active_idx'); // For open deals count
            $table->index(['account_id', 'status'], 'deals_account_status_idx'); // For account deals
            $table->index(['stage', 'status'], 'deals_stage_status_idx'); // For stage filtering
            // Covering index for open deals (includes all commonly queried columns)
            $table->index(['status', 'stage', 'amount'], 'deals_open_covering_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
