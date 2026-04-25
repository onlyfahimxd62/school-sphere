<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->string('name', 32);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'branch_id', 'name']);
            $table->index(['tenant_id', 'is_current']);
        });

        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 32);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('weight', 5, 2)->default(1)->comment('Used to weight term in final grade');
            $table->integer('sort_order')->default(0);
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('locked_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['academic_year_id', 'name']);
        });

        Schema::create('holiday_calendars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->foreignId('academic_year_id')->nullable()->constrained();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->date('holiday_date');
            $table->date('holiday_end_date')->nullable();
            $table->string('type', 32)->default('public')
                ->comment('public|religious|school|exam|term_break');
            $table->boolean('is_recurring')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'holiday_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holiday_calendars');
        Schema::dropIfExists('terms');
        Schema::dropIfExists('academic_years');
    }
};
