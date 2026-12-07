<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0)->index();
        });

        Schema::create('content_applications', function (Blueprint $table): void {
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['content_id', 'application_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_applications');
        Schema::table('contents', function (Blueprint $table): void {
            $table->dropIndex(['sort_order']);
            $table->dropColumn('sort_order');
        });
    }
};
