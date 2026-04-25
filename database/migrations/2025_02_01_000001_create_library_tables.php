<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('book_categories')->nullOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('dewey_code', 16)->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('book_categories');
            $table->string('isbn', 20)->nullable()->index();
            $table->string('title');
            $table->string('subtitle', 255)->nullable();
            $table->string('author', 255)->nullable();
            $table->string('publisher', 120)->nullable();
            $table->integer('publication_year')->nullable();
            $table->string('edition', 32)->nullable();
            $table->string('language', 32)->default('en');
            $table->integer('pages')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'title']);
        });

        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('accession_no', 64);
            $table->string('barcode', 64)->nullable()->index();
            $table->string('shelf', 32)->nullable();
            $table->string('condition', 16)->default('good');
            $table->string('status', 16)->default('available')
                ->comment('available|issued|reserved|lost|damaged|withdrawn');
            $table->boolean('is_reference_only')->default(false);
            $table->date('acquired_on')->nullable();
            $table->decimal('acquisition_cost', 10, 2)->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'accession_no']);
        });

        Schema::create('book_issues', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_copy_id')->constrained();
            // students or employees
            $table->morphs('borrower');
            $table->date('issued_on');
            $table->date('due_on');
            $table->date('returned_on')->nullable();
            $table->integer('renewal_count')->default(0);
            $table->string('status', 16)->default('issued')
                ->comment('issued|returned|overdue|lost');
            $table->foreignId('issued_by')->nullable()->constrained('users');
            $table->foreignId('returned_to')->nullable()->constrained('users');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('book_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained();
            $table->morphs('requester');
            $table->dateTime('requested_at');
            $table->dateTime('expires_at');
            $table->string('status', 16)->default('waiting');
            $table->timestamps();
        });

        Schema::create('book_fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_issue_id')->constrained();
            $table->decimal('amount', 10, 2);
            $table->string('reason', 32)->comment('overdue|lost|damaged');
            $table->string('status', 16)->default('pending')
                ->comment('pending|paid|waived');
            $table->foreignId('waived_by')->nullable()->constrained('users');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('digital_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->nullable()->constrained();
            $table->string('title');
            $table->string('file_path');
            $table->string('format', 16)->default('pdf');
            $table->boolean('watermark')->default(true);
            $table->boolean('copy_protect')->default(true);
            $table->date('available_until')->nullable();
            $table->timestamps();
        });

        Schema::create('digital_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->ipAddress('ip')->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('digital_views');
        Schema::dropIfExists('digital_books');
        Schema::dropIfExists('book_fines');
        Schema::dropIfExists('book_holds');
        Schema::dropIfExists('book_issues');
        Schema::dropIfExists('book_copies');
        Schema::dropIfExists('books');
        Schema::dropIfExists('book_categories');
    }
};
