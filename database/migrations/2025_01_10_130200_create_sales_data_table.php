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
        Schema::create('sales_data', function (Blueprint $table) {
            $table->id();
            $table->date('sale_date')->index(); // Critical for time-series queries
            $table->foreignId('account_id')->nullable()->constrained('accounts')->onDelete('set null')->index();
            $table->foreignId('deal_id')->nullable()->constrained('deals')->onDelete('set null')->index();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('USD');
            $table->string('product_category')->nullable()->index();
            $table->timestamps();

            // Composite index for daily sales queries (most common query pattern)
            $table->index(['sale_date', 'amount'], 'sales_date_amount_idx');
            // Index for account-based queries
            $table->index(['account_id', 'sale_date'], 'sales_account_date_idx');
            // Covering index for daily aggregations (includes all commonly queried columns)
            $table->index(['sale_date', 'amount', 'account_id'], 'sales_date_covering_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_data');
    }
};
