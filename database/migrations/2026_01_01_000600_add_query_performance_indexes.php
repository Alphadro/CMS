<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the lookups the public and admin APIs run on every request.
 * PostgreSQL does not index foreign key columns automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table): void {
            // Every list filters by type and orders by the manual sort order.
            $table->index(['type', 'sort_order'], 'contents_type_sort_order_index');
        });

        Schema::table('content_applications', function (Blueprint $table): void {
            // The primary key starts with content_id; the application page looks up by application_id.
            $table->index('application_id', 'content_applications_application_id_index');
        });

        Schema::table('content_media', function (Blueprint $table): void {
            // Used to find where a media file is attached (delete protection, usage checks).
            $table->index('media_id', 'content_media_media_id_index');
        });

        Schema::table('content_revisions', function (Blueprint $table): void {
            $table->index('translation_id', 'content_revisions_translation_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('content_revisions', fn (Blueprint $table) => $table->dropIndex('content_revisions_translation_id_index'));
        Schema::table('content_media', fn (Blueprint $table) => $table->dropIndex('content_media_media_id_index'));
        Schema::table('content_applications', fn (Blueprint $table) => $table->dropIndex('content_applications_application_id_index'));
        Schema::table('contents', fn (Blueprint $table) => $table->dropIndex('contents_type_sort_order_index'));
    }
};
