<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_store_ratings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('store', 32);
            $table->decimal('rating', 3, 2);
            $table->unsignedBigInteger('total_votes')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['application_id', 'store']);
            $table->index(['application_id', 'position']);
        });

        Schema::create('application_experiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_translation_id')->constrained()->cascadeOnDelete();
            $table->string('display_name', 120);
            $table->string('source_store', 32)->nullable();
            $table->decimal('rating', 3, 2)->nullable();
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['application_translation_id', 'is_active', 'position']);
        });

        Schema::create('application_faqs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_translation_id')->constrained()->cascadeOnDelete();
            $table->string('question', 255);
            $table->longText('answer');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['application_translation_id', 'is_active', 'position']);
        });

        Schema::create('application_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_translation_id')->constrained()->cascadeOnDelete();
            $table->string('version', 80);
            $table->string('platform', 32)->nullable();
            $table->string('title', 255);
            $table->longText('body');
            $table->date('released_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['application_translation_id', 'is_active', 'released_at']);
        });

        Schema::create('application_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 12);
            $table->string('type', 20);
            $table->string('name', 120)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('message');
            $table->string('status', 20)->default('pending');
            $table->text('admin_note')->nullable();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['application_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_reports');
        Schema::dropIfExists('application_updates');
        Schema::dropIfExists('application_faqs');
        Schema::dropIfExists('application_experiences');
        Schema::dropIfExists('application_store_ratings');
    }
};
