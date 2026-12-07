<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('content_id')->unique()->constrained('contents')->cascadeOnDelete();
            $table->string('developer_name', 160)->nullable();
            $table->string('version', 80)->nullable();
            $table->string('package_identifier', 255)->nullable()->index();
            $table->json('platforms')->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedBigInteger('installation_count')->nullable();
            $table->unsignedBigInteger('total_votes')->nullable();
            $table->decimal('average_rating', 3, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('application_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 12);
            $table->longText('description')->nullable();
            $table->longText('prayer_text')->nullable();
            $table->longText('privacy_policy')->nullable();
            $table->json('technical_info')->nullable();
            $table->timestamps();
            $table->unique(['application_id', 'locale']);
        });

        Schema::create('application_downloads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('store', 32);
            $table->string('platform', 32)->nullable();
            $table->string('label', 120)->nullable();
            $table->string('url', 2048);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['application_id', 'position']);
            $table->index(['application_id', 'store', 'platform']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_downloads');
        Schema::dropIfExists('application_translations');
        Schema::dropIfExists('applications');
    }
};
