<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('item_categories')->nullOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->boolean('is_asset')->default(false);
            $table->integer('depreciation_months')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('item_categories');
            $table->string('sku', 64);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('uom', 16)->default('pcs')->comment('Unit of measure');
            $table->decimal('reorder_level', 12, 2)->default(0);
            $table->decimal('average_cost', 12, 2)->default(0);
            $table->boolean('is_asset')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'sku']);
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('phone', 32)->nullable();
            $table->string('email', 190)->nullable();
            $table->text('address')->nullable();
            $table->string('vat_no', 40)->nullable();
            $table->string('bin_no', 40)->nullable();
            $table->decimal('rating', 3, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('store_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->string('code', 32);
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('grns', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('store_locations');
            $table->foreignId('vendor_id')->constrained();
            $table->string('grn_no', 40);
            $table->date('received_on');
            $table->string('po_no', 40)->nullable();
            $table->string('invoice_no', 40)->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('status', 16)->default('draft');
            $table->foreignId('received_by')->nullable()->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['tenant_id', 'grn_no']);
        });

        Schema::create('grn_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grn_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('total', 14, 2);
            $table->json('asset_tags')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('store_locations');
            $table->foreignId('item_id')->constrained();
            $table->decimal('quantity', 14, 2)->default(0);
            $table->decimal('average_cost', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['store_id', 'item_id']);
        });

        Schema::create('stock_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('store_locations');
            $table->string('issue_no', 40);
            $table->date('issued_on');
            $table->morphs('issued_to');
            $table->string('purpose', 255)->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['tenant_id', 'issue_no']);
        });

        Schema::create('stock_issue_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('asset_register', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->string('asset_tag', 64)->unique();
            $table->date('acquired_on');
            $table->decimal('acquisition_cost', 14, 2);
            $table->decimal('book_value', 14, 2);
            $table->date('last_depreciated_on')->nullable();
            $table->morphs('assigned_to');
            $table->string('status', 16)->default('in_use')
                ->comment('in_use|in_store|disposed|lost');
            $table->timestamps();
        });

        Schema::create('depreciation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('run_date');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('total_amount', 14, 2);
            $table->json('summary')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('depreciation_runs');
        Schema::dropIfExists('asset_register');
        Schema::dropIfExists('stock_issue_lines');
        Schema::dropIfExists('stock_issues');
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('grn_lines');
        Schema::dropIfExists('grns');
        Schema::dropIfExists('store_locations');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('items');
        Schema::dropIfExists('item_categories');
    }
};
