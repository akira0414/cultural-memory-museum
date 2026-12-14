<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('name', 80); $table->string('email', 254)->unique();
            $table->timestamp('email_verified_at')->nullable(); $table->string('password');
            $table->boolean('is_admin')->default(false); $table->rememberToken(); $table->timestamps();
        });
        Schema::create('archive_items', function (Blueprint $table): void {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('seed_key')->nullable()->unique(); $table->string('title', 200);
            $table->string('media_type', 20)->nullable(); $table->string('category', 200)->nullable();
            $table->unsignedInteger('quantity')->default(1); $table->string('period_text', 200)->nullable();
            $table->unsignedSmallInteger('year_start')->nullable()->index(); $table->unsignedSmallInteger('year_end')->nullable();
            $table->string('place', 200)->nullable()->index(); $table->string('people', 200)->nullable();
            $table->string('event', 200)->nullable(); $table->json('keywords')->nullable();
            $table->string('source', 200)->nullable(); $table->string('recorder', 200)->nullable();
            $table->string('interviewer', 200)->nullable(); $table->date('interview_date')->nullable();
            $table->text('description')->nullable(); $table->text('notes')->nullable();
            $table->string('license', 100)->nullable(); $table->boolean('rights_confirmed')->default(false);
            $table->string('status', 20)->default('draft')->index(); $table->boolean('is_demo')->default(false);
            $table->json('demo_data')->nullable(); $table->text('search_text');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable(); $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
        Schema::create('stored_media', function (Blueprint $table): void {
            $table->id(); $table->foreignId('archive_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('path'); $table->string('original_name'); $table->string('mime_type', 120);
            $table->string('extension', 10); $table->unsignedBigInteger('size');
            $table->string('checksum', 64); $table->longText('preview_text')->nullable(); $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('stored_media'); Schema::dropIfExists('archive_items'); Schema::dropIfExists('users');
    }
};
